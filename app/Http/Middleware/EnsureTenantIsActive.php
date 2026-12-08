<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureTenantIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return $this->deny($request, 'Unauthenticated.', 401);
        }

        if (! $user->is_active) {
            return $this->logoutAndDeny($request, 'Akun Anda sedang dinonaktifkan.');
        }

        if ($user->isSuperAdmin()) {
            return $next($request);
        }

        if ($user->tenant_id === null || ! $user->tenant || ! $user->tenant->is_active) {
            return $this->logoutAndDeny($request, 'Sekolah/tenant tidak aktif atau tidak terdaftar.');
        }

        return $next($request);
    }

    private function logoutAndDeny(Request $request, string $message): Response
    {
        if ($request->is('api/*') || $request->expectsJson()) {
            $request->user()?->currentAccessToken()?->delete();

            return response()->json([
                'message' => $message,
            ], 403);
        }

        Auth::guard('web')->logout();
        if ($request->hasSession()) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return redirect()->route('login')->withErrors(['email' => $message]);
    }

    private function deny(Request $request, string $message, int $status): Response
    {
        if ($request->is('api/*') || $request->expectsJson()) {
            return response()->json(['message' => $message], $status);
        }

        return redirect()->route('login');
    }
}
