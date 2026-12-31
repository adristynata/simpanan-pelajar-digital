<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Enums\SchoolLevel;
use App\Http\Controllers\Controller;
use App\Http\Requests\SuperAdmin\StoreTenantRequest;
use App\Http\Requests\SuperAdmin\UpdateTenantRequest;
use App\Models\Tenant;
use App\Services\AuditService;
use App\Services\TokenService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class TenantController extends Controller
{
    public function __construct(
        private readonly AuditService $audit,
        private readonly TokenService $tokens,
    ) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Tenant::class);

        $tenants = Tenant::query()
            ->withCount('adminTenants')
            ->when($request->filled('level'), fn ($q) => $q->where('level', $request->string('level')->toString()))
            ->when($request->filled('search'), function ($q) use ($request) {
                $term = '%'.$request->string('search')->toString().'%';
                $q->where(fn ($sub) => $sub->where('name', 'like', $term)->orWhere('school_code', 'like', $term));
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $studentCounts = Schema::hasTable('students')
            ? DB::table('students')->select('tenant_id', DB::raw('COUNT(*) as total'))->groupBy('tenant_id')->pluck('total', 'tenant_id')
            : collect();

        return view('super-admin.tenants.index', [
            'tenants' => $tenants,
            'studentCounts' => $studentCounts,
            'levels' => SchoolLevel::cases(),
        ]);
    }

    public function store(StoreTenantRequest $request): RedirectResponse
    {
        $this->authorize('create', Tenant::class);

        $data = $request->validated();
        $data['is_active'] = $request->boolean('is_active', true);

        $tenant = Tenant::query()->create($data);

        $this->audit->log('tenant.created', $tenant, newValues: $tenant->toArray(), tenantId: $tenant->id);

        return redirect()
            ->route('super-admin.tenants.index')
            ->with('status', "Sekolah {$tenant->name} berhasil ditambahkan.");
    }

    public function update(UpdateTenantRequest $request, Tenant $tenant): RedirectResponse
    {
        $this->authorize('update', $tenant);

        $old = $tenant->toArray();
        $data = $request->validated();
        $data['is_active'] = $request->boolean('is_active', $tenant->is_active);

        $tenant->update($data);

        if (! $tenant->is_active) {
            $this->revokeTenantAccess($tenant);
        }

        $this->audit->log('tenant.updated', $tenant, oldValues: $old, newValues: $tenant->fresh()->toArray(), tenantId: $tenant->id);

        return redirect()
            ->route('super-admin.tenants.index')
            ->with('status', "Data sekolah {$tenant->name} diperbarui.");
    }

    public function toggleStatus(Request $request, Tenant $tenant): RedirectResponse|JsonResponse
    {
        $this->authorize('update', $tenant);

        $old = ['is_active' => $tenant->is_active];
        $tenant->update(['is_active' => ! $tenant->is_active]);

        if (! $tenant->is_active) {
            $this->revokeTenantAccess($tenant);
        }

        $this->audit->log(
            $tenant->is_active ? 'tenant.activated' : 'tenant.deactivated',
            $tenant,
            oldValues: $old,
            newValues: ['is_active' => $tenant->is_active],
            tenantId: $tenant->id,
        );

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $tenant->is_active ? 'Sekolah diaktifkan.' : 'Sekolah dinonaktifkan.',
                'is_active' => $tenant->is_active,
            ]);
        }

        return redirect()
            ->route('super-admin.tenants.index')
            ->with('status', "Status sekolah {$tenant->name} diubah menjadi ".($tenant->is_active ? 'Aktif' : 'Nonaktif').'.');
    }

    /**
     * Saat tenant dinonaktifkan, seluruh token API dan sesi web milik
     * siswa/admin tenant tersebut dicabut agar akses tidak tersisa.
     */
    private function revokeTenantAccess(Tenant $tenant): void
    {
        $tokens = $this->tokens->revokeForTenant($tenant->id);
        $sessions = $this->tokens->revokeSessionsForTenant($tenant->id);

        $this->audit->log('tenant.tokens_revoked', $tenant, metadata: [
            'revoked_tokens' => $tokens,
            'revoked_sessions' => $sessions,
            'reason' => 'tenant_deactivated',
        ], tenantId: $tenant->id);
    }
}
