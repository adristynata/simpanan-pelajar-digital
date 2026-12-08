<?php

use App\Models\SavingsAccount;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Tenant;
use App\Models\Transaction;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Support\Facades\Cache;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    TenantContext::clear();
    Cache::flush(); // reset rate limiter (throttle:6,1) antar test
    $this->app['auth']->forgetGuards(); // jangan bawa user hasil actingAs dari test lain
});

afterEach(function () {
    TenantContext::clear();
});

function makeStudentApi(Tenant $tenant, string $nis, string $password = 'rahasia123', bool $isActive = true): array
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

    return [$user, $student, $schoolClass];
}

function makeAccountApi(Tenant $tenant, Student $student, float $balance = 0): SavingsAccount
{
    return TenantContext::runFor($tenant->id, fn () => SavingsAccount::query()->create([
        'tenant_id' => $tenant->id,
        'student_id' => $student->id,
        'account_number' => sprintf('%03d%06d', $tenant->id, $student->id),
        'balance' => $balance,
    ]));
}

test('siswa dapat login dengan NIS dan menerima token', function () {
    $tenant = Tenant::factory()->create();
    [$user] = makeStudentApi($tenant, '10001');

    $response = $this->postJson('/api/v1/auth/login', [
        'username' => '10001',
        'password' => 'rahasia123',
    ]);

    $response->assertOk()
        ->assertJsonStructure(['token', 'user' => ['name', 'username']])
        ->assertJsonPath('user.username', '10001');

    expect($response->json('token'))->toBeString()
        ->and($user->fresh()->last_login_at)->not->toBeNull();
});

test('login ditolak jika password salah', function () {
    $tenant = Tenant::factory()->create();
    makeStudentApi($tenant, '10001');

    $this->postJson('/api/v1/auth/login', [
        'username' => '10001',
        'password' => 'salah',
    ])->assertUnauthorized()->assertJsonPath('message', 'NIS atau password salah.');
});

test('login memilih akun yang cocok saat NIS sama antar tenant', function () {
    $tenantA = Tenant::factory()->create(['school_code' => 'SMAN1']);
    $tenantB = Tenant::factory()->create(['school_code' => 'SMPH']);

    makeStudentApi($tenantA, '10001', 'password-a');
    [$userB] = makeStudentApi($tenantB, '10001', 'password-b');

    $response = $this->postJson('/api/v1/auth/login', [
        'username' => '10001',
        'password' => 'password-b',
    ]);

    $response->assertOk()->assertJsonPath('user.username', '10001');
    expect($userB->tokens()->count())->toBe(1);
});

test('login ditolak jika akun siswa dinonaktifkan', function () {
    $tenant = Tenant::factory()->create();
    makeStudentApi($tenant, '10001', 'rahasia123', isActive: false);

    $this->postJson('/api/v1/auth/login', [
        'username' => '10001',
        'password' => 'rahasia123',
    ])->assertForbidden()->assertJsonPath('message', 'Akun Anda sedang dinonaktifkan.');
});

test('login ditolak jika tenant tidak aktif', function () {
    $tenant = Tenant::factory()->create(['is_active' => false]);
    makeStudentApi($tenant, '10001');

    $this->postJson('/api/v1/auth/login', [
        'username' => '10001',
        'password' => 'rahasia123',
    ])->assertForbidden()->assertJsonPath('message', 'Sekolah tidak aktif atau tidak terdaftar.');
});

test('siswa dapat melihat profil dan saldo tabungan', function () {
    $tenant = Tenant::factory()->create();
    [$user, $student] = makeStudentApi($tenant, '10001');
    makeAccountApi($tenant, $student, 25000);

    Sanctum::actingAs($user);

    $this->getJson('/api/v1/me')
        ->assertOk()
        ->assertJsonPath('data.nis', '10001')
        ->assertJsonPath('data.class', 'Kelas 7A')
        ->assertJsonPath('data.account.balance', '25000.00');
});

test('siswa hanya melihat transaksi miliknya sendiri, terbaru dahulu', function () {
    $tenantA = Tenant::factory()->create(['school_code' => 'SMAN1']);
    $tenantB = Tenant::factory()->create(['school_code' => 'SMPH']);

    [$userA, $studentA] = makeStudentApi($tenantA, '10001');
    [, $studentB] = makeStudentApi($tenantB, '20001');

    $accountA = makeAccountApi($tenantA, $studentA, 10000);
    $accountB = makeAccountApi($tenantB, $studentB, 5000);

    $adminA = User::factory()->adminTenant($tenantA)->create();

    TenantContext::runFor($tenantA->id, function () use ($tenantA, $accountA, $studentA, $adminA) {
        Transaction::query()->create([
            'tenant_id' => $tenantA->id,
            'savings_account_id' => $accountA->id,
            'student_id' => $studentA->id,
            'recorded_by' => $adminA->id,
            'reference_number' => 'TRX-A1',
            'type' => 'deposit',
            'amount' => 10000,
            'balance_before' => 0,
            'balance_after' => 10000,
            'transacted_at' => now()->subDay(),
        ]);
        Transaction::query()->create([
            'tenant_id' => $tenantA->id,
            'savings_account_id' => $accountA->id,
            'student_id' => $studentA->id,
            'recorded_by' => $adminA->id,
            'reference_number' => 'TRX-A2',
            'type' => 'deposit',
            'amount' => 5000,
            'balance_before' => 10000,
            'balance_after' => 15000,
            'transacted_at' => now(),
        ]);
    });

    $adminB = User::factory()->adminTenant($tenantB)->create();
    TenantContext::runFor($tenantB->id, function () use ($tenantB, $accountB, $studentB, $adminB) {
        Transaction::query()->create([
            'tenant_id' => $tenantB->id,
            'savings_account_id' => $accountB->id,
            'student_id' => $studentB->id,
            'recorded_by' => $adminB->id,
            'reference_number' => 'TRX-B1',
            'type' => 'deposit',
            'amount' => 5000,
            'balance_before' => 0,
            'balance_after' => 5000,
            'transacted_at' => now(),
        ]);
    });

    Sanctum::actingAs($userA);

    $this->getJson('/api/v1/transactions')
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.reference_number', 'TRX-A2')
        ->assertJsonPath('data.1.reference_number', 'TRX-A1')
        ->assertJsonPath('meta.total', 2);
});

test('logout mencabut token yang sedang dipakai', function () {
    $tenant = Tenant::factory()->create();
    [$user] = makeStudentApi($tenant, '10001');

    $login = $this->postJson('/api/v1/auth/login', [
        'username' => '10001',
        'password' => 'rahasia123',
    ]);

    $token = $login->json('token');

    $this->withToken($token)->postJson('/api/v1/auth/logout')->assertOk();

    expect($user->tokens()->count())->toBe(0);

    $this->app['auth']->forgetGuards(); // simulasikan siklus request baru (container baru)

    $this->withToken($token)->getJson('/api/v1/me')->assertUnauthorized();
});

test('admin tenant tidak dapat mengakses endpoint siswa', function () {
    $tenant = Tenant::factory()->create();
    $admin = User::factory()->adminTenant($tenant)->create();

    Sanctum::actingAs($admin);

    $this->getJson('/api/v1/me')->assertForbidden();
});

test('endpoint siswa memerlukan autentikasi', function () {
    $this->getJson('/api/v1/me')->assertUnauthorized();
    $this->getJson('/api/v1/transactions')->assertUnauthorized();
});
