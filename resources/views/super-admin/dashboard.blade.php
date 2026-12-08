<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="font-bold text-xl text-slate-900 leading-tight">Super Admin Dashboard</h2>
                <p class="text-xs text-slate-500 mt-0.5">Monitoring Multitenant SimPel (SD / SMP / SMA / SMK / Universitas)</p>
            </div>
            <a href="{{ route('super-admin.tenants.index') }}" class="px-4 py-2 rounded-lg bg-emerald-600 text-white text-sm font-semibold hover:bg-emerald-700 transition">
                Kelola Sekolah
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
                    <div class="text-xs font-semibold uppercase text-slate-500">Total Sekolah Tenant</div>
                    <div class="text-3xl font-bold text-slate-900 mt-1">{{ $stats['total_tenants'] }}</div>
                    <div class="text-xs text-emerald-600 mt-1">{{ $stats['active_tenants'] }} sekolah aktif</div>
                </div>
                <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
                    <div class="text-xs font-semibold uppercase text-slate-500">Admin Sekolah</div>
                    <div class="text-3xl font-bold text-slate-900 mt-1">{{ $stats['total_admin_tenants'] }}</div>
                    <div class="text-xs text-slate-500 mt-1">Pengelola tenant terdaftar</div>
                </div>
                <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
                    <div class="text-xs font-semibold uppercase text-slate-500">Total Siswa Terdaftar</div>
                    <div class="text-3xl font-bold text-slate-900 mt-1">{{ number_format($stats['total_students']) }}</div>
                    <div class="text-xs text-slate-500 mt-1">Seluruh jenjang sekolah</div>
                </div>
                <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
                    <div class="text-xs font-semibold uppercase text-slate-500">Total Saldo Platform</div>
                    <div class="text-2xl font-bold text-emerald-700 mt-1">Rp {{ number_format($stats['total_savings'], 0, ',', '.') }}</div>
                    <div class="text-xs text-slate-500 mt-1">Akumulasi tabungan pelajar</div>
                </div>
            </div>

            <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
                <h3 class="text-sm font-bold text-slate-800 mb-3">Distribusi Sekolah per Jenjang</h3>
                <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3">
                    @foreach($stats['tenants_by_level'] as $level => $count)
                        <div class="p-3 rounded-lg bg-slate-50 border border-slate-100 flex items-center justify-between">
                            <span class="font-semibold text-slate-700">{{ $level }}</span>
                            <span class="px-2.5 py-0.5 rounded-full bg-indigo-100 text-indigo-700 text-xs font-bold">{{ $count }}</span>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="text-sm font-bold text-slate-800">Sekolah Terbaru</h3>
                        <a href="{{ route('super-admin.tenants.index') }}" class="text-xs text-emerald-600 font-semibold hover:underline">Lihat Semua</a>
                    </div>
                    <div class="divide-y divide-slate-100 text-sm">
                        @forelse($recentTenants as $t)
                            <div class="py-2.5 flex items-center justify-between">
                                <div>
                                    <div class="font-semibold text-slate-800">{{ $t->name }}</div>
                                    <div class="text-xs text-slate-500">{{ $t->level->value }} • {{ $t->school_code }}</div>
                                </div>
                                <span class="text-xs px-2 py-0.5 rounded-full {{ $t->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' }}">
                                    {{ $t->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </div>
                        @empty
                            <p class="text-slate-500 text-xs py-4">Belum ada sekolah terdaftar.</p>
                        @endforelse
                    </div>
                </div>

                <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="text-sm font-bold text-slate-800">Audit Trail Terbaru</h3>
                        <a href="{{ route('super-admin.audit-logs.index') }}" class="text-xs text-emerald-600 font-semibold hover:underline">Lihat Audit Trail</a>
                    </div>
                    <div class="divide-y divide-slate-100 text-xs">
                        @forelse($recentAudits as $log)
                            <div class="py-2.5 flex items-center justify-between gap-2">
                                <div>
                                    <span class="font-mono font-semibold text-slate-800">{{ $log->event }}</span>
                                    <div class="text-slate-500">{{ $log->actor?->name ?? 'System' }} • {{ $log->tenant?->school_code ?? 'Global' }}</div>
                                </div>
                                <span class="text-slate-400 whitespace-nowrap">{{ $log->created_at?->diffForHumans() }}</span>
                            </div>
                        @empty
                            <p class="text-slate-500 py-4">Belum ada audit log.</p>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
