<?php

namespace App\Http\Middleware;

use App\Models\Tenant;
use App\Services\AuditService;
use App\Support\TenantContext;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerifyTenantScope
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            TenantContext::clear();
            abort(401, 'Unauthenticated.');
        }

        if ($user->isSuperAdmin()) {
            TenantContext::clear();

            return $next($request);
        }

        if ($user->tenant_id === null) {
            TenantContext::clear();
            abort(403, 'Tenant scope is missing for this account.');
        }

        // Prevent client-side tenant_id payload tampering.
        if ($request->has('tenant_id') && (int) $request->input('tenant_id') !== (int) $user->tenant_id) {
            app(AuditService::class)->log('security.cross_tenant_denied', metadata: [
                'attempted_tenant_id' => $request->input('tenant_id'),
                'path' => $request->path(),
            ]);
            abort(403, 'Cross-tenant access is forbidden.');
        }

        // Verify all bound route models belong to the authenticated user's tenant.
        foreach ($request->route()?->parameters() ?? [] as $param) {
            if ($param instanceof Tenant && (int) $param->id !== (int) $user->tenant_id) {
                app(AuditService::class)->log('security.cross_tenant_denied', $param, metadata: [
                    'attempted_tenant_id' => $param->id,
                    'path' => $request->path(),
                ]);
                abort(403, 'Cross-tenant access is forbidden.');
            }

            if ($param instanceof Model && array_key_exists('tenant_id', $param->getAttributes())) {
                if ((int) $param->getAttribute('tenant_id') !== (int) $user->tenant_id) {
                    app(AuditService::class)->log('security.cross_tenant_denied', $param, metadata: [
                        'attempted_tenant_id' => $param->getAttribute('tenant_id'),
                        'path' => $request->path(),
                    ]);
                    abort(403, 'Cross-tenant resource access is forbidden.');
                }
            }
        }

        TenantContext::set((int) $user->tenant_id);

        try {
            return $next($request);
        } finally {
            TenantContext::clear();
        }
    }
}
