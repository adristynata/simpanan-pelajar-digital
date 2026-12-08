<?php

namespace App\Http\Middleware;

use App\Services\AuditService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json(['message' => 'Unauthenticated.'], 401);
            }

            return redirect()->route('login');
        }

        if (! $user->hasRole(...$roles)) {
            app(AuditService::class)->log('security.unauthorized_role_denied', metadata: [
                'required_roles' => $roles,
                'path' => $request->path(),
            ]);
            abort(403, 'Anda tidak memiliki kewenangan untuk mengakses fitur ini.');
        }

        return $next($request);
    }
}
