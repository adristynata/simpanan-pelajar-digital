<?php

namespace App\Policies;

use App\Models\SchoolClass;
use App\Models\User;

class SchoolClassPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdminTenant();
    }

    public function view(User $user, SchoolClass $schoolClass): bool
    {
        return $user->isAdminTenant() && (int) $user->tenant_id === (int) $schoolClass->tenant_id;
    }

    public function create(User $user): bool
    {
        return $user->isAdminTenant();
    }

    public function update(User $user, SchoolClass $schoolClass): bool
    {
        return $user->isAdminTenant() && (int) $user->tenant_id === (int) $schoolClass->tenant_id;
    }

    public function delete(User $user, SchoolClass $schoolClass): bool
    {
        return $user->isAdminTenant() && (int) $user->tenant_id === (int) $schoolClass->tenant_id;
    }
}
