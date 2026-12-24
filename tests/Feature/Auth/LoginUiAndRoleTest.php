<?php

use App\Models\AuditLog;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

test('semua rute halaman login tampil dengan desain split-card dan switcher dua peran', function () {
    $this->get(route('login'))
        ->assertOk()
        ->assertSee('Selamat Datang')
        ->assertSee('Admin Bank')
        ->assertSee('Super Admin')
        ->assertSee('login-hero-3d.jpg');

    $this->get(route('login.admin-bank'))
        ->assertOk()
        ->assertSee('Admin Bank');

    $this->get(route('login.super-admin'))
        ->assertOk()
        ->assertSee('Super Admin');
});

test('login admin bank berhasil untuk admin tenant dan menolak super admin dengan audit log', function () {
    $tenant = Tenant::factory()->create();
    $admin = User::factory()->adminTenant($tenant)->create([
        'email' => 'admin.bank@simpel.test',
        'password' => Hash::make('SecretPass123!'),
    ]);
    $superAdmin = User::factory()->superAdmin()->create([
        'email' => 'super.mismatch@simpel.test',
        'password' => Hash::make('SecretPass123!'),
    ]);

    $this->post(route('login.admin-bank.store'), [
        'email' => $superAdmin->email,
        'password' => 'SecretPass123!',
    ])->assertSessionHasErrors('email');

    $this->assertGuest();
    expect(AuditLog::query()->where('event', 'auth.login.role_mismatch')->exists())->toBeTrue();

    $this->post(route('login.admin-bank.store'), [
        'email' => $admin->email,
        'password' => 'SecretPass123!',
    ])->assertRedirect(route('dashboard'));

    $this->assertAuthenticatedAs($admin);
});

test('login super admin berhasil untuk super admin dan menolak admin tenant', function () {
    $tenant = Tenant::factory()->create();
    $admin = User::factory()->adminTenant($tenant)->create([
        'email' => 'admin.mismatch@simpel.test',
        'password' => Hash::make('SecretPass123!'),
    ]);
    $superAdmin = User::factory()->superAdmin()->create([
        'email' => 'super.ok@simpel.test',
        'password' => Hash::make('SecretPass123!'),
    ]);

    $this->post(route('login.super-admin.store'), [
        'email' => $admin->email,
        'password' => 'SecretPass123!',
    ])->assertSessionHasErrors('email');

    $this->assertGuest();

    $this->post(route('login.super-admin.store'), [
        'email' => $superAdmin->email,
        'password' => 'SecretPass123!',
    ])->assertRedirect(route('dashboard'));

    $this->assertAuthenticatedAs($superAdmin);
});
