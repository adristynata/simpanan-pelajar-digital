<x-app-layout>
    <x-slot name="header">
        <h2 class="font-bold text-xl text-slate-900 leading-tight">Audit Trail Lintas Platform (Immutable)</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-4">
            <form method="GET" action="{{ route('super-admin.audit-logs.index') }}" class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm flex flex-wrap items-center gap-3">
                <select name="tenant_id" class="rounded-lg border-slate-300 text-sm">
                    <option value="">Semua Sekolah</option>
                    @foreach($tenants as $t)
                        <option value="{{ $t->id }}" @selected((string) request('tenant_id') === (string) $t->id)>{{ $t->name }} ({{ $t->school_code }})</option>
                    @endforeach
                </select>
                <select name="actor_role" class="rounded-lg border-slate-300 text-sm">
                    <option value="">Semua Role</option>
                    @foreach($roles as $r)
                        <option value="{{ $r->value }}" @selected(request('actor_role') === $r->value)>{{ $r->label() }}</option>
                    @endforeach
                </select>
                <input type="text" name="event" value="{{ request('event') }}" placeholder="Filter event (mis. security, tenant)" class="rounded-lg border-slate-300 text-sm w-56" />
                <input type="date" name="date_from" value="{{ request('date_from') }}" class="rounded-lg border-slate-300 text-sm" />
                <input type="date" name="date_to" value="{{ request('date_to') }}" class="rounded-lg border-slate-300 text-sm" />
                <button type="submit" class="px-4 py-2 rounded-lg bg-slate-800 text-white text-sm font-medium hover:bg-slate-700">Filter</button>
            </form>

            <div
                data-vue-component="AuditTrailViewer"
                data-vue-props="{{ json_encode(['logs' => $logs->items()]) }}"
            ></div>

            <div class="mt-4">
                {{ $logs->links() }}
            </div>
        </div>
    </div>
</x-app-layout>
