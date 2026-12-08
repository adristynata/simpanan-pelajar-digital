<?php

use App\Enums\Role;
use App\Models\Tenant;
use App\Models\User;
use App\Support\TenantContext;
use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

beforeEach(function () {
    TenantContext::clear();

    if (! Schema::hasTable('tenant_probe_items')) {
        Schema::create('tenant_probe_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('title');
            $table->timestamps();
        });
    }

    Route::middleware(['web', 'auth', 'tenant.active', 'tenant.scope'])
        ->group(function () {
            Route::get('/_test/tenant-probe', fn () => response()->json(['ok' => true]));
            Route::post('/_test/tenant-probe', fn () => response()->json(['ok' => true]));
            Route::get('/_test/tenant-bound/{tenant}', fn (Tenant $tenant) => response()->json(['tenant' => $tenant->id]));
            Route::get('/_test/super-admin-only', fn () => response()->json(['ok' => true]))
                ->middleware('role:super_admin');
        });
});

afterEach(function () {
    TenantContext::clear();
    Schema::dropIfExists('tenant_probe_items');
});

class TenantProbeItem extends Model
{
    use BelongsToTenant;

    protected $table = 'tenant_probe_items';

    protected $fillable = ['tenant_id', 'title'];
}

test('tenant scope is fail-closed when unauthenticated or without tenant context', function () {
    $tenantA = Tenant::factory()->create(['name' => 'SMAN 1', 'school_code' => 'SMAN1']);
    $tenantB = Tenant::factory()->create(['name' => 'SMP Harapan', 'school_code' => 'SMPH']);

    TenantContext::runFor($tenantA->id, fn () => TenantProbeItem::create(['title' => 'Data A']));
    TenantContext::runFor($tenantB->id, fn () => TenantProbeItem::create(['title' => 'Data B']));

    TenantContext::clear();

    expect(TenantProbeItem::query()->count())->toBe(0);
    expect(fn () => TenantProbeItem::create(['title' => 'Orphan']))->toThrow(RuntimeException::class);
});

test('admin tenant can only access records within their own tenant and cannot mutate tenant_id', function () {
    $tenantA = Tenant::factory()->create(['name' => 'SMAN 1', 'school_code' => 'SMAN1']);
    $tenantB = Tenant::factory()->create(['name' => 'SMP Harapan', 'school_code' => 'SMPH']);

    $adminA = User::factory()->adminTenant($tenantA)->create();

    $itemA = TenantContext::runFor($tenantA->id, fn () => TenantProbeItem::create(['title' => 'Item A']));
    $itemB = TenantContext::runFor($tenantB->id, fn () => TenantProbeItem::create(['title' => 'Item B']));

    $this->actingAs($adminA);

    $visible = TenantProbeItem::query()->pluck('id')->all();
    expect($visible)->toBe([$itemA->id])
        ->and(TenantProbeItem::query()->find($itemB->id))->toBeNull();

    expect(function () use ($itemA, $tenantB) {
        $itemA->update(['tenant_id' => $tenantB->id]);
    })->toThrow(RuntimeException::class);
});

test('verify tenant scope middleware blocks forged tenant_id input and cross-tenant route binding', function () {
    $tenantA = Tenant::factory()->create();
    $tenantB = Tenant::factory()->create();
    $adminA = User::factory()->adminTenant($tenantA)->create();

    $this->actingAs($adminA)
        ->post('/_test/tenant-probe', ['tenant_id' => $tenantB->id])
        ->assertForbidden();

    $this->actingAs($adminA)
        ->get('/_test/tenant-bound/'.$tenantB->id)
        ->assertForbidden();

    $this->actingAs($adminA)
        ->get('/_test/tenant-bound/'.$tenantA->id)
        ->assertOk();
});

test('ensure tenant is active middleware logs out and blocks users of inactive tenant', function () {
    $inactiveTenant = Tenant::factory()->inactive()->create();
    $admin = User::factory()->adminTenant($inactiveTenant)->create();

    $this->actingAs($admin)
        ->get('/_test/tenant-probe')
        ->assertRedirect('/login');

    $this->assertGuest();
});

test('role middleware enforces RBAC and web login rejects student role', function () {
    $tenant = Tenant::factory()->create();
    $admin = User::factory()->adminTenant($tenant)->create();
    $superAdmin = User::factory()->superAdmin()->create();
    $student = User::factory()->student($tenant)->create([
        'email' => 'siswa@simpel.test',
        'password' => Hash::make('password123'),
    ]);

    $this->actingAs($admin)
        ->get('/_test/super-admin-only')
        ->assertForbidden();

    $this->actingAs($superAdmin)
        ->get('/_test/super-admin-only')
        ->assertOk();

    auth()->logout();
    session()->invalidate();

    $this->post('/login', [
        'email' => $student->email,
        'password' => 'password123',
    ])->assertSessionHasErrors('email');

    $this->assertGuest();
});

test('web login applies rate limiter after 5 failed attempts', function () {
    $superAdmin = User::factory()->superAdmin()->create([
        'email' => 'rate@simpel.test',
        'password' => Hash::make('correct-password'),
    ]);

    for ($i = 0; $i < 5; $i++) {
        $this->post('/login', [
            'email' => $superAdmin->email,
            'password' => 'wrong-password',
        ])->assertSessionHasErrors('email');
    }

    $response = $this->post('/login', [
        'email' => $superAdmin->email,
        'password' => 'correct-password',
    ]);

    $response->assertSessionHasErrors('email');
    $this->assertGuest();
});

test('super admin seeder creates active super admin with argon2id hash', function () {
    $this->seed(\Database\Seeders\SuperAdminSeeder::class);

    $superAdmin = User::query()->where('email', 'superadmin@simpel.sch.id')->first();

    expect($superAdmin)->not->toBeNull()
        ->and($superAdmin->role)->toBe(Role::SuperAdmin)
        ->and($superAdmin->tenant_id)->toBeNull()
        ->and($superAdmin->is_active)->toBeTrue()
        ->and(password_get_info($superAdmin->password)['algoName'])->toBe('argon2id');
});
