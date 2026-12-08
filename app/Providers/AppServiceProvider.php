<?php

namespace App\Providers;

use App\Models\AuditLog;
use App\Models\Tenant;
use App\Models\User;
use App\Policies\AdminTenantPolicy;
use App\Policies\AuditLogPolicy;
use App\Policies\TenantPolicy;
use Illuminate\Support\Facades\Gate;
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
    }
}
