<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\SuperAdmin\StoreAdminTenantRequest;
use App\Http\Requests\SuperAdmin\UpdateAdminTenantRequest;
use App\Models\Tenant;
use App\Models\User;
use App\Services\AuditService;
use App\Services\TokenService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AdminTenantController extends Controller
{
    public function __construct(
        private readonly AuditService $audit,
        private readonly TokenService $tokens,
    ) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', User::class);

        $admins = User::query()
            ->with('tenant:id,name,school_code,level,is_active')
            ->where('role', Role::AdminTenant->value)
            ->when($request->filled('tenant_id'), fn ($q) => $q->where('tenant_id', $request->integer('tenant_id')))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $tenants = Tenant::query()->orderBy('name')->get(['id', 'name', 'school_code', 'level', 'is_active']);

        return view('super-admin.admin-tenants.index', [
            'admins' => $admins,
            'tenants' => $tenants,
        ]);
    }

    public function store(StoreAdminTenantRequest $request): RedirectResponse
    {
        $this->authorize('create', User::class);

        $data = $request->validated();

        $admin = DB::transaction(function () use ($data, $request) {
            $admin = new User([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'],   // di-hash otomatis oleh cast 'hashed'
                'is_active' => $request->boolean('is_active', true),
            ]);

            $admin->forceFill([
                'tenant_id' => $data['tenant_id'],
                'role' => Role::AdminTenant,
                'email_verified_at' => now(),
            ])->save();

            $this->audit->log(
                'admin_tenant.created',
                $admin,
                newValues: [
                    'tenant_id' => $admin->tenant_id,
                    'name' => $admin->name,
                    'email' => $admin->email,
                    'is_active' => $admin->is_active,
                ],
                tenantId: $admin->tenant_id,
            );

            return $admin;
        });

        return redirect()
            ->route('super-admin.admin-tenants.index')
            ->with('status', "Admin Tenant {$admin->name} berhasil dibuat.");
    }

    public function update(UpdateAdminTenantRequest $request, User $adminTenant): RedirectResponse
    {
        abort_unless($adminTenant->role === Role::AdminTenant, 404);
        $this->authorize('update', $adminTenant);

        $data = $request->validated();

        DB::transaction(function () use ($data, $request, $adminTenant) {
            $old = [
                'tenant_id' => $adminTenant->tenant_id,
                'name' => $adminTenant->name,
                'email' => $adminTenant->email,
                'is_active' => $adminTenant->is_active,
            ];

            $adminTenant->fill([
                'name' => $data['name'],
                'email' => $data['email'],
                'is_active' => $request->boolean('is_active', $adminTenant->is_active),
            ]);

            if (! empty($data['password'])) {
                $adminTenant->password = $data['password'];
            }

            $adminTenant->forceFill(['tenant_id' => $data['tenant_id']])->save();

            // Akun nonaktif atau password diganti: sesi lama tidak boleh tetap berlaku.
            $passwordChanged = ! empty($data['password']);
            if (! $adminTenant->is_active || $passwordChanged) {
                $revoked = $this->tokens->revokeAllForUser($adminTenant);
                $sessions = $this->tokens->revokeSessionsForUser($adminTenant);

                $this->audit->log('admin_tenant.tokens_revoked', $adminTenant, metadata: [
                    'revoked_tokens' => $revoked,
                    'revoked_sessions' => $sessions,
                    'reason' => $adminTenant->is_active ? 'password_changed' : 'admin_deactivated',
                ], tenantId: $adminTenant->tenant_id);
            }

            $this->audit->log(
                'admin_tenant.updated',
                $adminTenant,
                oldValues: $old,
                newValues: [
                    'tenant_id' => $adminTenant->tenant_id,
                    'name' => $adminTenant->name,
                    'email' => $adminTenant->email,
                    'is_active' => $adminTenant->is_active,
                    'password_changed' => ! empty($data['password']),
                ],
                tenantId: $adminTenant->tenant_id,
            );
        });

        return redirect()
            ->route('super-admin.admin-tenants.index')
            ->with('status', "Admin Tenant {$adminTenant->name} diperbarui.");
    }

    public function toggleStatus(Request $request, User $adminTenant): RedirectResponse|JsonResponse
    {
        abort_unless($adminTenant->role === Role::AdminTenant, 404);
        $this->authorize('update', $adminTenant);

        DB::transaction(function () use ($adminTenant) {
            $old = ['is_active' => $adminTenant->is_active];
            $adminTenant->update(['is_active' => ! $adminTenant->is_active]);

            if (! $adminTenant->is_active) {
                $revoked = $this->tokens->revokeAllForUser($adminTenant);
                $sessions = $this->tokens->revokeSessionsForUser($adminTenant);

                $this->audit->log('admin_tenant.tokens_revoked', $adminTenant, metadata: [
                    'revoked_tokens' => $revoked,
                    'revoked_sessions' => $sessions,
                    'reason' => 'admin_deactivated',
                ], tenantId: $adminTenant->tenant_id);
            }

            $this->audit->log(
                $adminTenant->is_active ? 'admin_tenant.activated' : 'admin_tenant.deactivated',
                $adminTenant,
                oldValues: $old,
                newValues: ['is_active' => $adminTenant->is_active],
                tenantId: $adminTenant->tenant_id,
            );
        });

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $adminTenant->is_active ? 'Akun diaktifkan.' : 'Akun dinonaktifkan.',
                'is_active' => $adminTenant->is_active,
            ]);
        }

        return redirect()
            ->route('super-admin.admin-tenants.index')
            ->with('status', "Status akun {$adminTenant->name} diperbarui.");
    }
}