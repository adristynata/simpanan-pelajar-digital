<x-app-layout>
    <x-slot name="header">
        <h2 class="font-bold text-xl text-slate-900 leading-tight">Manajemen Sekolah</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-4">
            @if (session('status'))
                <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-medium">
                    {{ session('status') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-sm">
                    <ul class="list-disc list-inside space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div
                data-vue-component="TenantManager"
                data-vue-props="{{ json_encode([
                    'tenants' => $tenants->items(),
                    'studentCounts' => $studentCounts,
                    'levels' => array_map(fn ($l) => $l->value, $levels),
                    'filters' => request()->only(['search', 'level']),
                    'routes' => [
                        'index' => route('super-admin.tenants.index'),
                        'store' => route('super-admin.tenants.store'),
                        'updateBase' => route('super-admin.tenants.update', '__ID__'),
                        'toggleBase' => route('super-admin.tenants.toggle', '__ID__'),
                        'adminTenantsIndex' => route('super-admin.admin-tenants.index'),
                    ],
                ]) }}"
            ></div>

            <div class="mt-4">
                {{ $tenants->links() }}
            </div>
        </div>
    </div>
</x-app-layout>
