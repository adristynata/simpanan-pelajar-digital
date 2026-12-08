<?php

namespace App\Policies;

use App\Models\Student;
use App\Models\User;

class StudentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdminTenant();
    }

    public function view(User $user, Student $student): bool
    {
        if ($user->isAdminTenant()) {
            return (int) $user->tenant_id === (int) $student->tenant_id;
        }

        return $user->isStudent() && (int) $user->id === (int) $student->user_id;
    }

    public function create(User $user): bool
    {
        return $user->isAdminTenant();
    }

    public function update(User $user, Student $student): bool
    {
        return $user->isAdminTenant() && (int) $user->tenant_id === (int) $student->tenant_id;
    }
}
