<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\User;

class AdminTenantPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isSuperAdmin();
    }

    public function view(User $user, User $target): bool
    {
        return $user->isSuperAdmin() && $target->role === Role::AdminTenant;
    }

    public function create(User $user): bool
    {
        return $user->isSuperAdmin();
    }

    public function update(User $user, User $target): bool
    {
        return $user->isSuperAdmin() && $target->role === Role::AdminTenant;
    }
}
