<x-app-layout>
    <x-slot name="header">
        <h2 class="font-bold text-xl text-slate-900 dark:text-gray-100 leading-tight">Audit Trail Lintas Platform (Immutable)</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-4">
            <form method="GET" action="{{ route('super-admin.audit-logs.index') }}" class="bg-white dark:bg-gray-800 p-4 rounded-xl border border-slate-200 dark:border-gray-700 shadow-sm flex flex-wrap items-end gap-3">
                <div>
                    <label for="tenant_id" class="block text-xs font-semibold uppercase text-slate-500 dark:text-gray-400 mb-1">Sekolah</label>
                    <select id="tenant_id" name="tenant_id" class="rounded-lg border-slate-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 text-sm">
                        <option value="">Semua Sekolah</option>
                        @foreach($tenants as $t)
                            <option value="{{ $t->id }}" @selected((string) request('tenant_id') === (string) $t->id)>{{ $t->name }} ({{ $t->school_code }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="actor_role" class="block text-xs font-semibold uppercase text-slate-500 dark:text-gray-400 mb-1">Role</label>
                    <select id="actor_role" name="actor_role" class="rounded-lg border-slate-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 text-sm">
                        <option value="">Semua Role</option>
                        @foreach($roles as $r)
                            <option value="{{ $r->value }}" @selected(request('actor_role') === $r->value)>{{ $r->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="event" class="block text-xs font-semibold uppercase text-slate-500 dark:text-gray-400 mb-1">Event</label>
                    <input id="event" type="text" name="event" value="{{ request('event') }}" placeholder="mis. security, tenant" class="rounded-lg border-slate-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 dark:placeholder-gray-500 text-sm w-56" />
                </div>
                <div>
                    <label for="date_from" class="block text-xs font-semibold uppercase text-slate-500 dark:text-gray-400 mb-1">Dari</label>
                    <input id="date_from" type="date" name="date_from" value="{{ request('date_from') }}" class="rounded-lg border-slate-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 text-sm" />
                </div>
                <div>
                    <label for="date_to" class="block text-xs font-semibold uppercase text-slate-500 dark:text-gray-400 mb-1">Sampai</label>
                    <input id="date_to" type="date" name="date_to" value="{{ request('date_to') }}" class="rounded-lg border-slate-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 text-sm" />
                </div>
                <button type="submit" class="px-4 py-2 rounded-lg bg-slate-800 dark:bg-slate-700 text-white text-sm font-medium hover:bg-slate-700 dark:hover:bg-slate-600 transition">Filter</button>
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
