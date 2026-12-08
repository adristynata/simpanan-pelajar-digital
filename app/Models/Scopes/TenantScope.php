<?php

namespace App\Models\Scopes;

use App\Support\TenantContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;
use Illuminate\Support\Facades\Auth;

class TenantScope implements Scope
{
    /**
     * Apply fail-closed tenant isolation to every Eloquent query.
     */
    public function apply(Builder $builder, Model $model): void
    {
        if (TenantContext::isBypassed()) {
            return;
        }

        if (TenantContext::id() !== null) {
            $builder->where($model->qualifyColumn('tenant_id'), '=', TenantContext::id());

            return;
        }

        if (Auth::hasUser()) {
            $user = Auth::user();

            if ($user->isSuperAdmin()) {
                return;
            }

            if ($user->tenant_id !== null) {
                $builder->where($model->qualifyColumn('tenant_id'), '=', $user->tenant_id);

                return;
            }
        }

        // Fail-closed: deny all rows when no valid tenant context exists.
        $builder->whereRaw('1 = 0');
    }
}
