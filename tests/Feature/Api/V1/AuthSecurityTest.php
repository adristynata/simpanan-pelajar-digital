<?php

use App\Models\AuditLog;
use App\Models\SavingsAccount;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Tenant;
use App\Models\User;
use App\Services\StudentService;
use App\Support\TenantContext;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\PersonalAccessToken;

beforeEach(function () {
    TenantContext::clear();
    Cache::flush();
    $this->app['auth']->forgetGuards();
});

afterEach(function () {
    Carbon::setTestNow();
    TenantContext::clear();
});

/**
 * Buat siswa + akun login pada tenant tertentu (helper lokal, nama unik).
 *
 * @return array{0: User, 1: Student}
 */
function makeSecStudent(Tenant $tenant, string $nis, string $password = 'rahasia123', bool $isActive = true): array
{
    $schoolClass = TenantContext::runFor($tenant->id, fn () => SchoolClass::query()->create([
        'tenant_id' => $tenant->id,
        'name' => 'Kelas 7A',
    ]));

    $user = User::factory()->student($tenant)->create([
        'name' => "Siswa {$nis}",
        'username' => $nis,
        'password' => $password,
        'is_active' => $isActive,
    ]);

    $student = TenantContext::runFor($tenant->id, function () use ($user, $schoolClass, $nis, $isActive) {
        $student = new Student([
            'school_class_id' => $schoolClass->id,
            'nis' => $nis,
            'full_name' => "Siswa {$nis}",
            'is_active' => $isActive,
        ]);
        $student->forceFill(['user_id' => $user->id])->save();

        return $student;
    });

    return [$user, $student];
}

test('login dengan school_code memilih tenant yang benar saat NIS sama', function () {
    $tenantA = Tenant::factory()->create(['school_code' => 'SMAN1']);
    $tenantB = Tenant::factory()->create(['school_code' => 'SMAN2']);

    [, $studentA] = makeSecStudent($tenantA, '10001', 'password-a');
    [, $studentB] = makeSecStudent($tenantB, '10001', 'password-b');

    // Tanpa school_code: perilaku lama, memilih akun yang password-nya cocok.
    $this->postJson('/api/v1/auth/login', [
        'username' => '10001',
        'password' => 'password-b',
    ])->assertOk()->assertJsonPath('user.username', '10001');

    // Dengan school_code huruf kecil: dinormalisasi uppercase, tenant A terpilih.
    $this->postJson('/api/v1/auth/login', [
        'username' => '10001',
        'password' => 'password-a',
        'school_code' => 'sman1',
    ])->assertOk()->assertJsonPath('user.username', '10001');

    // Password tenant B dikirim dengan school_code tenant A: harus ditolak.
    $this->postJson('/api/v1/auth/login', [
        'username' => '10001',
        'password' => 'password-b',
        'school_code' => 'SMAN1',
    ])->assertUnauthorized()->assertJsonPath('message', 'NIS atau password salah.');

    expect($studentA->user->tokens()->count())->toBe(1)
        ->and($studentB->user->tokens()->count())->toBe(1);
});

test('login dengan school_code tidak dikenal ditolak dengan pesan generik', function () {
    $tenant = Tenant::factory()->create(['school_code' => 'SMAN1']);
    makeSecStudent($tenant, '10001');

    $this->postJson('/api/v1/auth/login', [
        'username' => '10001',
        'password' => 'rahasia123',
        'school_code' => 'TIDAKADA',
    ])->assertUnauthorized()->assertJsonPath('message', 'NIS atau password salah.');
});

test('login gagal berulang dikunci sementara dan tercatat di audit tanpa password', function () {
    $tenant = Tenant::factory()->create(['school_code' => 'SMAN1']);
    makeSecStudent($tenant, '10001');

    for ($i = 0; $i < 5; $i++) {
        $this->postJson('/api/v1/auth/login', [
            'username' => '10001',
            'password' => 'salah-'.$i,
            'school_code' => 'SMAN1',
        ])->assertUnauthorized();
    }

    // Percobaan ke-6, walau password benar, tetap dikunci.
    $locked = $this->postJson('/api/v1/auth/login', [
        'username' => '10001',
        'password' => 'rahasia123',
        'school_code' => 'SMAN1',
    ]);

    $locked->assertStatus(429)->assertHeader('Retry-After');

    $failedLogs = AuditLog::query()->where('event', 'auth.api_login.failed')->get();
    expect($failedLogs)->toHaveCount(5);

    foreach ($failedLogs as $log) {
        $encoded = json_encode($log->metadata);
        expect($encoded)->not->toContain('salah-')
            ->and($encoded)->not->toContain('rahasia123')
            ->and($encoded)->toContain('10001');
    }

    expect(AuditLog::query()->where('event', 'auth.api_login.locked')->exists())->toBeTrue();
});

test('login sukses mereset penghitung percobaan gagal', function () {
    $tenant = Tenant::factory()->create(['school_code' => 'SMAN1']);
    makeSecStudent($tenant, '10001');

    for ($i = 0; $i < 4; $i++) {
        $this->postJson('/api/v1/auth/login', [
            'username' => '10001',
            'password' => 'salah',
            'school_code' => 'SMAN1',
        ])->assertUnauthorized();
    }

    $this->postJson('/api/v1/auth/login', [
        'username' => '10001',
        'password' => 'rahasia123',
        'school_code' => 'SMAN1',
    ])->assertOk();

    // Setelah sukses, jatah percobaan pulih: 5 kegagalan baru masih 401, bukan 429.
    for ($i = 0; $i < 5; $i++) {
        $this->postJson('/api/v1/auth/login', [
            'username' => '10001',
            'password' => 'salah',
            'school_code' => 'SMAN1',
        ])->assertUnauthorized();
    }

    expect(AuditLog::query()->where('event', 'auth.api_login.success')->count())->toBe(1);
});

test('login sukses mencatat audit', function () {
    $tenant = Tenant::factory()->create(['school_code' => 'SMAN1']);
    makeSecStudent($tenant, '10001');

    $this->postJson('/api/v1/auth/login', [
        'username' => '10001',
        'password' => 'rahasia123',
        'school_code' => 'SMAN1',
    ])->assertOk();

    $log = AuditLog::query()->where('event', 'auth.api_login.success')->first();
    expect($log)->not->toBeNull()
        ->and($log->tenant_id)->toBe($tenant->id)
        ->and(json_encode($log->metadata))->not->toContain('rahasia123');
});

test('token API kedaluwarsa setelah 30 hari', function () {
    $tenant = Tenant::factory()->create(['school_code' => 'SMAN1']);
    [$user] = makeSecStudent($tenant, '10001');

    $login = $this->postJson('/api/v1/auth/login', [
        'username' => '10001',
        'password' => 'rahasia123',
    ])->assertOk();

    $token = $login->json('token');
    $expiration = (int) config('sanctum.expiration');
    expect($expiration)->toBe(43200); // 30 hari dalam menit

    // Hari ke-29: token masih berlaku.
    Carbon::setTestNow(now()->addDays(29));
    $this->app['auth']->forgetGuards();
    $this->withHeader('Authorization', 'Bearer '.$token)
        ->getJson('/api/v1/me')
        ->assertOk();

    // Hari ke-31: token ditolak.
    Carbon::setTestNow(now()->addDays(31));
    $this->app['auth']->forgetGuards();
    $this->withHeader('Authorization', 'Bearer '.$token)
        ->getJson('/api/v1/me')
        ->assertUnauthorized();

    expect($user->tokens()->count())->toBe(1);
});

test('menonaktifkan siswa mencabut token API-nya', function () {
    $tenant = Tenant::factory()->create(['school_code' => 'SMAN1']);
    [$user, $student] = makeSecStudent($tenant, '10001');

    $login = $this->postJson('/api/v1/auth/login', [
        'username' => '10001',
        'password' => 'rahasia123',
    ])->assertOk();
    $token = $login->json('token');

    expect(PersonalAccessToken::query()->count())->toBe(1);

    TenantContext::runFor($tenant->id, function () use ($student) {
        app(StudentService::class)->update($student, ['is_active' => false]);
    });

    expect($user->fresh()->is_active)->toBeFalse()
        ->and(PersonalAccessToken::query()->count())->toBe(0)
        ->and(AuditLog::query()->where('event', 'student.tokens_revoked')->exists())->toBeTrue();

    $this->app['auth']->forgetGuards();
    $this->withHeader('Authorization', 'Bearer '.$token)
        ->getJson('/api/v1/me')
        ->assertUnauthorized();
});

test('menonaktifkan tenant mencabut semua token siswa di tenant itu saja', function () {
    $tenantA = Tenant::factory()->create(['school_code' => 'SMAN1']);
    $tenantB = Tenant::factory()->create(['school_code' => 'SMAN2']);

    makeSecStudent($tenantA, '10001');
    makeSecStudent($tenantB, '10001');

    $this->postJson('/api/v1/auth/login', ['username' => '10001', 'password' => 'rahasia123', 'school_code' => 'SMAN1'])->assertOk();
    $this->postJson('/api/v1/auth/login', ['username' => '10001', 'password' => 'rahasia123', 'school_code' => 'SMAN2'])->assertOk();

    $superAdmin = User::factory()->superAdmin()->create();

    $this->actingAs($superAdmin)
        ->patchJson(route('super-admin.tenants.toggle', $tenantA))
        ->assertOk()
        ->assertJsonPath('is_active', false);

    $remaining = PersonalAccessToken::query()->get();
    expect($remaining)->toHaveCount(1)
        ->and($remaining->first()->tokenable->tenant_id)->toBe($tenantB->id)
        ->and(AuditLog::query()->where('event', 'tenant.tokens_revoked')->where('tenant_id', $tenantA->id)->exists())->toBeTrue();
});

test('menonaktifkan admin tenant mencabut token dan sesinya', function () {
    $tenant = Tenant::factory()->create();
    $admin = User::factory()->adminTenant($tenant)->create();
    $superAdmin = User::factory()->superAdmin()->create();
    $admin->createToken('web-test');

    $this->actingAs($superAdmin)
        ->patchJson(route('super-admin.admin-tenants.toggle', $admin))
        ->assertOk();

    expect($admin->fresh()->is_active)->toBeFalse()
        ->and($admin->tokens()->count())->toBe(0)
        ->and(AuditLog::query()->where('event', 'admin_tenant.tokens_revoked')->where('auditable_id', $admin->id)->exists())->toBeTrue();
});

test('siswa dapat mengganti password sendiri dan token lain dicabut', function () {
    $tenant = Tenant::factory()->create(['school_code' => 'SMAN1']);
    [$user] = makeSecStudent($tenant, '10001');

    $first = $this->postJson('/api/v1/auth/login', ['username' => '10001', 'password' => 'rahasia123'])->json('token');
    $second = $this->postJson('/api/v1/auth/login', ['username' => '10001', 'password' => 'rahasia123'])->json('token');

    expect($user->tokens()->count())->toBe(2);

    $this->withHeader('Authorization', 'Bearer '.$second)
        ->postJson('/api/v1/auth/change-password', [
            'current_password' => 'rahasia123',
            'password' => 'PasswordBaru123',
            'password_confirmation' => 'PasswordBaru123',
        ])
        ->assertOk()
        ->assertJsonPath('message', 'Password berhasil diubah.');

    expect(Hash::check('PasswordBaru123', $user->fresh()->password))->toBeTrue()
        ->and($user->tokens()->count())->toBe(1);

    // Token yang dipakai request ini tetap hidup.
    $this->withHeader('Authorization', 'Bearer '.$second)
        ->getJson('/api/v1/me')
        ->assertOk();

    // Token lama dicabut.
    $this->app['auth']->forgetGuards();
    $this->withHeader('Authorization', 'Bearer '.$first)
        ->getJson('/api/v1/me')
        ->assertUnauthorized();

    // Password baru bisa dipakai login.
    $this->postJson('/api/v1/auth/login', ['username' => '10001', 'password' => 'PasswordBaru123'])->assertOk();

    $log = AuditLog::query()->where('event', 'auth.password_changed')->where('metadata->result', 'success')->first();
    expect($log)->not->toBeNull();
});

test('ganti password ditolak jika password saat ini salah', function () {
    $tenant = Tenant::factory()->create();
    [$user] = makeSecStudent($tenant, '10001');
    $token = $this->postJson('/api/v1/auth/login', ['username' => '10001', 'password' => 'rahasia123'])->json('token');

    $this->withHeader('Authorization', 'Bearer '.$token)
        ->postJson('/api/v1/auth/change-password', [
            'current_password' => 'keliru',
            'password' => 'PasswordBaru123',
            'password_confirmation' => 'PasswordBaru123',
        ])
        ->assertStatus(422)
        ->assertJsonPath('message', 'Password saat ini salah.');

    expect(Hash::check('rahasia123', $user->fresh()->password))->toBeTrue()
        ->and($user->tokens()->count())->toBe(1);
});

test('ganti password menolak password lemah dan konfirmasi tidak cocok', function () {
    $tenant = Tenant::factory()->create();
    makeSecStudent($tenant, '10001');
    $token = $this->postJson('/api/v1/auth/login', ['username' => '10001', 'password' => 'rahasia123'])->json('token');

    $this->withHeader('Authorization', 'Bearer '.$token)
        ->postJson('/api/v1/auth/change-password', [
            'current_password' => 'rahasia123',
            'password' => 'hanyahuruf',
            'password_confirmation' => 'hanyahuruf',
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['password']);

    $this->withHeader('Authorization', 'Bearer '.$token)
        ->postJson('/api/v1/auth/change-password', [
            'current_password' => 'rahasia123',
            'password' => 'PasswordBaru123',
            'password_confirmation' => 'PasswordLain123',
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['password']);
});

test('ganti password membutuhkan autentikasi dan dibatasi 5 percobaan per menit', function () {
    $this->postJson('/api/v1/auth/change-password', [
        'current_password' => 'x',
        'password' => 'PasswordBaru123',
        'password_confirmation' => 'PasswordBaru123',
    ])->assertUnauthorized();

    $tenant = Tenant::factory()->create();
    makeSecStudent($tenant, '10001');
    $token = $this->postJson('/api/v1/auth/login', ['username' => '10001', 'password' => 'rahasia123'])->json('token');

    for ($i = 0; $i < 5; $i++) {
        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/v1/auth/change-password', [
                'current_password' => 'keliru',
                'password' => 'PasswordBaru123',
                'password_confirmation' => 'PasswordBaru123',
            ])
            ->assertStatus(422);
    }

    $this->withHeader('Authorization', 'Bearer '.$token)
        ->postJson('/api/v1/auth/change-password', [
            'current_password' => 'rahasia123',
            'password' => 'PasswordBaru123',
            'password_confirmation' => 'PasswordBaru123',
        ])
        ->assertStatus(429);
});

test('endpoint API terautentikasi dibatasi 60 request per menit', function () {
    $tenant = Tenant::factory()->create();
    makeSecStudent($tenant, '10001');
    $token = $this->postJson('/api/v1/auth/login', ['username' => '10001', 'password' => 'rahasia123'])->json('token');

    for ($i = 0; $i < 60; $i++) {
        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/v1/theme')
            ->assertOk();
    }

    $this->withHeader('Authorization', 'Bearer '.$token)
        ->getJson('/api/v1/theme')
        ->assertStatus(429);
});

test('route web terautentikasi memakai throttle web-user', function () {
    $routes = collect(Route::getRoutes()->getRoutes());

    $dashboard = $routes->first(fn ($route) => $route->getName() === 'dashboard');
    $tenants = $routes->first(fn ($route) => $route->getName() === 'super-admin.tenants.index');
    $students = $routes->first(fn ($route) => $route->getName() === 'tenant.students.index');

    expect($dashboard->gatherMiddleware())->toContain('throttle:web-user')
        ->and($tenants->gatherMiddleware())->toContain('throttle:web-user')
        ->and($students->gatherMiddleware())->toContain('throttle:web-user');
});
