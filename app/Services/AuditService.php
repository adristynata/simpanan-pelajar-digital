<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use App\Support\SensitiveMasker;
use App\Support\TenantContext;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class AuditService
{
    /**
     * @param  array<string, mixed>  $oldValues
     * @param  array<string, mixed>  $newValues
     * @param  array<string, mixed>  $metadata
     */
    public function log(
        string $event,
        ?Model $auditable = null,
        array $oldValues = [],
        array $newValues = [],
        ?int $tenantId = null,
        ?User $actor = null,
        array $metadata = [],
    ): AuditLog {
        $resolvedActor = $actor ?? (Auth::hasUser() ? Auth::user() : null);

        $resolvedTenantId = $tenantId
            ?? ($auditable && isset($auditable->tenant_id) ? (int) $auditable->tenant_id : null)
            ?? TenantContext::id()
            ?? $resolvedActor?->tenant_id;

        $request = app()->bound('request') ? request() : null;

        return AuditLog::query()->create([
            'tenant_id' => $resolvedTenantId,
            'actor_id' => $resolvedActor?->id,
            'actor_role' => $resolvedActor?->role?->value,
            'event' => $event,
            'auditable_type' => $auditable ? $auditable::class : null,
            'auditable_id' => $auditable?->getKey(),
            'old_values' => $oldValues !== [] ? SensitiveMasker::mask($oldValues) : null,
            'new_values' => $newValues !== [] ? SensitiveMasker::mask($newValues) : null,
            'metadata' => $metadata !== [] ? SensitiveMasker::mask($metadata) : null,
            'ip_address' => $request?->ip(),
            'user_agent' => $request?->userAgent(),
            'created_at' => now(),
        ]);
    }
}
