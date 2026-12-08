<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Enums\Role;
use App\Enums\SchoolLevel;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', Tenant::class);

        $tenantsQuery = Tenant::query();
        $totalTenants = (clone $tenantsQuery)->count();
        $activeTenants = (clone $tenantsQuery)->where('is_active', true)->count();

        $byLevelRaw = Tenant::query()
            ->select('level', DB::raw('COUNT(*) as total'))
            ->groupBy('level')
            ->pluck('total', 'level')
            ->toArray();

        $tenantsByLevel = [];
        foreach (SchoolLevel::cases() as $level) {
            $tenantsByLevel[$level->value] = (int) ($byLevelRaw[$level->value] ?? 0);
        }

        $totalAdminTenants = User::query()->where('role', Role::AdminTenant->value)->count();
        $totalStudents = Schema::hasTable('students')
            ? (int) DB::table('students')->count()
            : 0;

        $totalSavings = Schema::hasTable('savings_accounts')
            ? (float) DB::table('savings_accounts')->sum('balance')
            : 0.0;

        $recentTenants = Tenant::query()
            ->withCount('adminTenants')
            ->latest()
            ->limit(6)
            ->get();

        $recentAudits = AuditLog::query()
            ->with(['tenant:id,name,school_code', 'actor:id,name,email'])
            ->latest('id')
            ->limit(8)
            ->get();

        return view('super-admin.dashboard', [
            'stats' => [
                'total_tenants' => $totalTenants,
                'active_tenants' => $activeTenants,
                'tenants_by_level' => $tenantsByLevel,
                'total_admin_tenants' => $totalAdminTenants,
                'total_students' => $totalStudents,
                'total_savings' => $totalSavings,
            ],
            'recentTenants' => $recentTenants,
            'recentAudits' => $recentAudits,
        ]);
    }
}
