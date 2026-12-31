<?php

namespace App\Policies;

use App\Models\Transaction;
use App\Models\User;

class TransactionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdminTenant();
    }

    public function create(User $user): bool
    {
        return $user->isAdminTenant();
    }

    public function view(User $user, Transaction $transaction): bool
    {
        if ($user->isAdminTenant()) {
            return (int) $user->tenant_id === (int) $transaction->tenant_id;
        }

        return $user->isStudent() && (int) $user->id === (int) $transaction->student?->user_id;
    }

    public function reverse(User $user, Transaction $transaction): bool
    {
        return $user->isAdminTenant()
            && (int) $user->tenant_id === (int) $transaction->tenant_id
            && $transaction->reversal_of_id === null;
    }
}
