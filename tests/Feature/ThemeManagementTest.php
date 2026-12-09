<?php

use App\Models\AuditLog;
use App\Models\Tenant;
use App\Models\Theme;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

test('super admin can create a theme with audit trail', function () {
    $superAdmin = User::factory()->superAdmin()->create();

    $this->actingAs($superAdmin)
        ->post(route('super-admin.themes.store'), [
            'name' => 'Tema Natal',
            'slug' => 'natal-khusus',
            'description' => 'Pohon natal dan salju',
            'is_active' => true,
            'is_default' => false,
        ])
        ->assertRedirect(route('super-admin.themes.index'));

    $theme = Theme::query()->where('slug', 'natal-khusus')->first();
    expect($theme)->not->toBeNull()
        ->and($theme->is_active)->toBeTrue()
        ->and(AuditLog::query()->where('event', 'theme.created')->exists())->toBeTrue();

    $this->actingAs($superAdmin)
        ->get(route('super-admin.themes.index'))
        ->assertOk()
        ->assertSee('Tema Natal');
});

test('super admin can update a theme and set a new default but cannot delete the default', function () {
    $superAdmin = User::factory()->superAdmin()->create();
    $theme = Theme::query()->create(['name' => 'Natal', 'slug' => 'natal', 'is_active' => true, 'is_default' => true]);
    $other = Theme::query()->create(['name' => 'Idul Fitri', 'slug' => 'idul-fitri', 'is_active' => true, 'is_default' => false]);

    $this->actingAs($superAdmin)
        ->put(route('super-admin.themes.update', $theme), [
            'name' => 'Natal Ceria',
            'slug' => 'natal',
            'description' => 'Nuansa natal ceria',
            'is_active' => true,
            'is_default' => true,
        ])
        ->assertRedirect(route('super-admin.themes.index'));

    expect($theme->fresh()->name)->toBe('Natal Ceria')
        ->and(AuditLog::query()->where('event', 'theme.updated')->exists())->toBeTrue();

    $this->actingAs($superAdmin)
        ->patch(route('super-admin.themes.set-default', $other))
        ->assertRedirect(route('super-admin.themes.index'));

    expect($other->fresh()->is_default)->toBeTrue()
        ->and($theme->fresh()->is_default)->toBeFalse()
        ->and(AuditLog::query()->where('event', 'theme.default')->exists())->toBeTrue();

    $this->actingAs($superAdmin)
        ->delete(route('super-admin.themes.destroy', $other))
        ->assertStatus(422);

    expect(Theme::query()->where('slug', 'idul-fitri')->exists())->toBeTrue();
});

test('non-default theme can be deleted and audits record it', function () {
    $superAdmin = User::factory()->superAdmin()->create();
    $theme = Theme::query()->create(['name' => 'Tahun Baru', 'slug' => 'tahun-baru', 'is_active' => true, 'is_default' => false]);

    $this->actingAs($superAdmin)
        ->delete(route('super-admin.themes.destroy', $theme))
        ->assertRedirect(route('super-admin.themes.index'));

    expect(Theme::query()->where('slug', 'tahun-baru')->exists())->toBeFalse()
        ->and(AuditLog::query()->where('event', 'theme.deleted')->exists())->toBeTrue();
});

test('admin bank can select a theme and dashboard reflects it', function () {
    $tenant = Tenant::factory()->create();
    $admin = User::factory()->adminTenant($tenant)->create();
    $theme = Theme::query()->create(['name' => 'Natal Bank', 'slug' => 'natal-bank', 'is_active' => true, 'is_default' => false]);

    $this->actingAs($admin)
        ->patch(route('tenant.theme.update'), [
            'theme_id' => $theme->id,
            'event_date' => now()->addDays(10)->toDateString(),
        ])
        ->assertRedirect(route('dashboard'));

    expect($tenant->fresh()->theme_id)->toBe($theme->id)
        ->and($tenant->fresh()->event_date->toDateString())->toBe(now()->addDays(10)->toDateString())
        ->and(AuditLog::query()->where('event', 'tenant.theme_changed')->where('tenant_id', $tenant->id)->exists())->toBeTrue();

    $this->actingAs($admin)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Natal Bank');
});

test('memilih tema tanpa hari H ditolak', function () {
    $tenant = Tenant::factory()->create();
    $admin = User::factory()->adminTenant($tenant)->create();
    $theme = Theme::query()->create(['name' => 'Natal', 'slug' => 'natal', 'is_active' => true, 'is_default' => false]);

    $this->actingAs($admin)
        ->from(route('dashboard'))
        ->patch(route('tenant.theme.update'), ['theme_id' => $theme->id])
        ->assertRedirect(route('dashboard'))
        ->assertSessionHasErrors('event_date');

    expect($tenant->fresh()->theme_id)->toBeNull();
});

test('hari H di masa lalu ditolak', function () {
    $tenant = Tenant::factory()->create();
    $admin = User::factory()->adminTenant($tenant)->create();
    $theme = Theme::query()->create(['name' => 'Natal', 'slug' => 'natal', 'is_active' => true, 'is_default' => false]);

    $this->actingAs($admin)
        ->from(route('dashboard'))
        ->patch(route('tenant.theme.update'), [
            'theme_id' => $theme->id,
            'event_date' => now()->subDay()->toDateString(),
        ])
        ->assertRedirect(route('dashboard'))
        ->assertSessionHasErrors('event_date');
});

test('admin bank can reset theme back to default', function () {
    $tenant = Tenant::factory()->create();
    $admin = User::factory()->adminTenant($tenant)->create();
    $theme = Theme::query()->create(['name' => 'Natal', 'slug' => 'natal', 'is_active' => true, 'is_default' => false]);
    $tenant->update(['theme_id' => $theme->id, 'event_date' => now()->addDays(10)]);

    $this->actingAs($admin)
        ->patch(route('tenant.theme.update'), ['theme_id' => ''])
        ->assertRedirect(route('dashboard'));

    expect($tenant->fresh()->theme_id)->toBeNull()
        ->and($tenant->fresh()->event_date)->toBeNull();
});

test('admin bank cannot access super admin theme management', function () {
    $tenant = Tenant::factory()->create();
    $admin = User::factory()->adminTenant($tenant)->create();
    $theme = Theme::query()->create(['name' => 'Natal', 'slug' => 'natal', 'is_active' => true]);

    $this->actingAs($admin)
        ->get(route('super-admin.themes.index'))
        ->assertForbidden();

    $this->actingAs($admin)
        ->post(route('super-admin.themes.store'), ['name' => 'X', 'slug' => 'x'])
        ->assertForbidden();
});

test('student api returns the bank chosen theme with event window, falling back to default', function () {
    $tenant = Tenant::factory()->create();
    $student = User::factory()->student($tenant)->create();
    $default = Theme::query()->create(['name' => 'Standar Event', 'slug' => 'standar-event', 'is_active' => true, 'is_default' => true]);
    $chosen = Theme::query()->create(['name' => 'Idul Fitri', 'slug' => 'idul-fitri', 'is_active' => true, 'is_default' => false]);

    Sanctum::actingAs($student);

    $this->getJson('/api/v1/theme')
        ->assertOk()
        ->assertJsonPath('data.code', 'standar-event')
        ->assertJsonPath('data.event_date', null);

    $tenant->update(['theme_id' => $chosen->id, 'event_date' => '2026-12-25']);
    $student->unsetRelation('tenant');

    $this->getJson('/api/v1/theme')
        ->assertOk()
        ->assertJsonPath('data.code', 'idul-fitri')
        ->assertJsonPath('data.name', 'Idul Fitri')
        ->assertJsonPath('data.event_date', '2026-12-25')
        ->assertJsonPath('data.starts_at', '2026-12-18')
        ->assertJsonPath('data.ends_at', '2026-12-25');
});