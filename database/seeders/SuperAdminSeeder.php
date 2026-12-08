<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class SuperAdminSeeder extends Seeder
{
    public function run(): void
    {
        $password = env('SUPERADMIN_PASSWORD');

        if (blank($password) || strlen($password) < 12) {
            $this->command?->error('Isi SUPERADMIN_PASSWORD di .env (minimal 12 karakter).');
            return;
        }

        $user = User::firstOrNew(['email' => 'superadmin@simpel.sch.id']);

        $user->forceFill([
            'tenant_id'         => null,
            'name'              => 'Super Admin SimPel',
            'role'              => Role::SuperAdmin,
            'password'          => $password,   // di-hash otomatis oleh cast 'hashed'
            'email_verified_at' => now(),
            'is_active'         => true,
        ])->save();
    }
}