<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Tenant;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', AuditLog::class);

        $logs = AuditLog::query()
            ->with(['tenant:id,name,school_code', 'actor:id,name,email'])
            ->when($request->filled('tenant_id'), fn ($q) => $q->where('tenant_id', $request->integer('tenant_id')))
            ->when($request->filled('event'), fn ($q) => $q->where('event', 'like', '%'.$request->string('event')->toString().'%'))
            ->when($request->filled('actor_role'), fn ($q) => $q->where('actor_role', $request->string('actor_role')->toString()))
            ->when($request->filled('date_from'), fn ($q) => $q->whereDate('created_at', '>=', $request->string('date_from')->toString()))
            ->when($request->filled('date_to'), fn ($q) => $q->whereDate('created_at', '<=', $request->string('date_to')->toString()))
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        $tenants = Tenant::query()->orderBy('name')->get(['id', 'name', 'school_code']);

        return view('super-admin.audit-logs.index', [
            'logs' => $logs,
            'tenants' => $tenants,
            'roles' => Role::cases(),
        ]);
    }
}
