<?php

namespace App\Traits;

use App\Models\Scopes\TenantScope;
use App\Models\Tenant;
use App\Support\TenantContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;
use RuntimeException;

trait BelongsToTenant
{
    public static function bootBelongsToTenant(): void
    {
        static::addGlobalScope(new TenantScope());
        static::creating(function (Model $model): void {
            $user = Auth::hasUser() ? Auth::user() : null;
            $isSuper = $user?->isSuperAdmin() ?? false;

            $effective = TenantContext::id() ?? ($user && ! $isSuper ? $user->tenant_id : null);

            if ($user && ! $isSuper && $effective === null) {
                throw new RuntimeException('Akun non-super-admin tanpa tenant tidak boleh membuat data.');
            }

            if (! empty($model->tenant_id)) {
                if (
                    ! TenantContext::isBypassed() && $effective !== null
                    && (int) $model->tenant_id !== (int) $effective
                ) {
                    throw new RuntimeException('Cross-tenant record creation is forbidden.');
                }
                return;
            }

            if ($effective === null) {
                throw new RuntimeException('Tenant context is required to create a tenant-scoped record.');
            }

            $model->tenant_id = $effective;
        });
        static::updating(function (Model $model): void {
            if ($model->isDirty('tenant_id') && ! TenantContext::isBypassed()) {
                throw new RuntimeException('Cross-tenant ownership modification is forbidden.');
            }
        });
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function scopeWithoutTenantScope(Builder $query): Builder
    {
        return $query->withoutGlobalScope(TenantScope::class);
    }
}
