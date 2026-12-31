<?php

namespace App\Providers;

use App\Models\AuditLog;
use App\Models\Tenant;
use App\Models\User;
use App\Policies\AdminTenantPolicy;
use App\Policies\AuditLogPolicy;
use App\Policies\TenantPolicy;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Gate::policy(Tenant::class, TenantPolicy::class);
        Gate::policy(User::class, AdminTenantPolicy::class);
        Gate::policy(AuditLog::class, AuditLogPolicy::class);

        $this->configureRateLimiting();
    }

    /**
     * Limiter bernama. Semua batas dikonfigurasi di satu tempat agar
     * endpoint baru tidak lupa dipasangi throttle.
     */
    private function configureRateLimiting(): void
    {
        // Login API: batas per IP longgar (NAT lab sekolah), batas per akun ketat.
        // Penghitungan percobaan gagal per akun dilakukan di AuthController.
        RateLimiter::for('api-login', function (Request $request) {
            return Limit::perMinute(120)
                ->by('ip:'.$request->ip())
                ->response(fn (Request $request, array $headers) => response()->json([
                    'message' => 'Terlalu banyak percobaan login. Coba lagi beberapa saat lagi.',
                ], 429, $headers));
        });

        // Endpoint API terautentikasi: 60 request/menit per user (fallback per IP).
        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(60)
                ->by('api:'.($request->user()?->getAuthIdentifier() ?? 'ip:'.$request->ip()))
                ->response(fn (Request $request, array $headers) => response()->json([
                    'message' => 'Terlalu banyak permintaan. Coba lagi sebentar lagi.',
                ], 429, $headers));
        });

        // Route web terautentikasi (dashboard, profil, admin): 120 request/menit per user.
        RateLimiter::for('web-user', function (Request $request) {
            return Limit::perMinute(120)
                ->by('web:'.($request->user()?->getAuthIdentifier() ?? 'ip:'.$request->ip()))
                ->response(fn (Request $request, array $headers) => response()
                    ->view('errors.too-many-requests', [], 429)
                    ->withHeaders($headers));
        });

        // Ganti password: 5 percobaan/menit per user.
        RateLimiter::for('password-change', function (Request $request) {
            return Limit::perMinute(5)
                ->by('password:'.($request->user()?->getAuthIdentifier() ?? 'ip:'.$request->ip()))
                ->response(fn (Request $request, array $headers) => $request->is('api/*')
                    ? response()->json([
                        'message' => 'Terlalu banyak percobaan ganti password. Coba lagi beberapa saat lagi.',
                    ], 429, $headers)
                    : response()->view('errors.too-many-requests', [], 429)->withHeaders($headers));
        });
    }
}
