<?php

use App\Models\User;

test('halaman root redirect ke halaman login', function () {
    $this->get('/')
        ->assertRedirect(route('login'));
});

test('rute forgot password sudah dihapus karena belum ada SMTP', function () {
    $this->get('/forgot-password')->assertNotFound();
    $this->post('/forgot-password', ['email' => 'x@y.com'])->assertNotFound();
});

test('super admin tidak bisa menghapus akunnya sendiri lewat profil', function () {
    $superAdmin = User::factory()->superAdmin()->create();

    $this->actingAs($superAdmin)
        ->delete(route('profile.destroy'), ['password' => 'password'])
        ->assertForbidden();

    expect(User::query()->whereKey($superAdmin->id)->exists())->toBeTrue();
});

test('halaman profil super admin tidak menampilkan form hapus akun', function () {
    $superAdmin = User::factory()->superAdmin()->create();

    $this->actingAs($superAdmin)
        ->get(route('profile.edit'))
        ->assertOk()
        ->assertDontSee('Delete Account');
});