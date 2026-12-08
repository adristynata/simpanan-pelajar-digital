<?php

use App\Enums\Role;
use App\Enums\SchoolLevel;
use App\Models\AuditLog;
use App\Models\Tenant;
use App\Models\User;

test('super admin can manage school tenants across SD SMP SMA SMK levels with audit trail', function () {
    $superAdmin = User::factory()->superAdmin()->create();

    $this->actingAs($superAdmin)
        ->get(route('super-admin.dashboard'))
        ->assertOk();

    $this->actingAs($superAdmin)
        ->post(route('super-admin.tenants.store'), [
            'name' => 'SMK Telkom Nusantara',
            'school_code' => 'smktelkom',
            'npsn' => '20299111',
            'level' => SchoolLevel::SMK->value,
            'address' => 'Jl. Pendidikan No. 1',
            'is_active' => true,
        ])
        ->assertRedirect(route('super-admin.tenants.index'));

    $tenant = Tenant::query()->where('school_code', 'SMKTELKOM')->first();
    expect($tenant)->not->toBeNull()
        ->and($tenant->level)->toBe(SchoolLevel::SMK)
        ->and($tenant->is_active)->toBeTrue();

    $this->actingAs($superAdmin)
        ->patch(route('super-admin.tenants.toggle', $tenant))
        ->assertRedirect(route('super-admin.tenants.index'));

    expect($tenant->fresh()->is_active)->toBeFalse()
        ->and(AuditLog::query()->where('event', 'tenant.created')->where('tenant_id', $tenant->id)->exists())->toBeTrue()
        ->and(AuditLog::query()->where('event', 'tenant.deactivated')->where('tenant_id', $tenant->id)->exists())->toBeTrue();
});

test('super admin can create and update admin tenant linked to a school', function () {
    $superAdmin = User::factory()->superAdmin()->create();
    $tenant = Tenant::factory()->create(['level' => SchoolLevel::SD]);

    $this->actingAs($superAdmin)
        ->post(route('super-admin.admin-tenants.store'), [
            'tenant_id' => $tenant->id,
            'name' => 'Ibu Sari Bendahara',
            'email' => 'sari@sdn1.sch.id',
            'password' => 'Bendahara123',
            'is_active' => true,
        ])
        ->assertRedirect(route('super-admin.admin-tenants.index'));

    $admin = User::query()->where('email', 'sari@sdn1.sch.id')->first();
    expect($admin)->not->toBeNull()
        ->and($admin->role)->toBe(Role::AdminTenant)
        ->and($admin->tenant_id)->toBe($tenant->id);

    $this->actingAs($superAdmin)
        ->get(route('super-admin.audit-logs.index'))
        ->assertOk()
        ->assertSee('admin_tenant.created');
});

test('toggle status returns json for ajax toggle switch', function () {
    $superAdmin = User::factory()->superAdmin()->create();
    $tenant = Tenant::factory()->create(['is_active' => true]);
    $admin = User::factory()->adminTenant($tenant)->create(['is_active' => true]);

    $this->actingAs($superAdmin)
        ->patchJson(route('super-admin.tenants.toggle', $tenant))
        ->assertOk()
        ->assertJsonPath('is_active', false);

    $this->actingAs($superAdmin)
        ->patchJson(route('super-admin.admin-tenants.toggle', $admin))
        ->assertOk()
        ->assertJsonPath('is_active', false);

    expect($tenant->fresh()->is_active)->toBeFalse()
        ->and($admin->fresh()->is_active)->toBeFalse();
});

test('admin tenant is forbidden from accessing super admin routes', function () {
    $tenant = Tenant::factory()->create();
    $admin = User::factory()->adminTenant($tenant)->create();

    $this->actingAs($admin)->get(route('super-admin.dashboard'))->assertForbidden();
    $this->actingAs($admin)->get(route('super-admin.tenants.index'))->assertForbidden();
    $this->actingAs($admin)->post(route('super-admin.tenants.store'), [])->assertForbidden();
    $this->actingAs($admin)->get(route('super-admin.admin-tenants.index'))->assertForbidden();
    $this->actingAs($admin)->get(route('super-admin.audit-logs.index'))->assertForbidden();
});
