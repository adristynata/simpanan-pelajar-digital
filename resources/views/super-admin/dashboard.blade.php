<x-app-layout>
    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            {{-- Greeting Header --}}
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 bg-white dark:bg-slate-800 rounded-2xl border border-slate-200/80 dark:border-slate-700 p-5 sm:p-6 shadow-sm">
                <div class="flex items-center gap-4">
                    <div class="h-14 w-14 rounded-2xl bg-indigo-50 dark:bg-slate-700/80 p-2 ring-1 ring-indigo-100 dark:ring-slate-600 shrink-0 flex items-center justify-center">
                        <img src="{{ asset('images/simpel-logo.png') }}" alt="Maskot SimPel" class="h-full w-full object-contain" />
                    </div>
                    <div>
                        <h1 class="text-xl sm:text-2xl font-bold text-slate-900 dark:text-white tracking-tight">
                            Selamat {{ now()->format('H') < 12 ? 'pagi' : (now()->format('H') < 15 ? 'siang' : (now()->format('H') < 18 ? 'sore' : 'malam')) }}, Super Admin
                        </h1>
                        <p class="text-sm text-slate-500 dark:text-slate-400 mt-0.5">Monitoring platform SimPel &mdash; {{ $stats['total_tenants'] }} sekolah terdaftar</p>
                    </div>
                </div>
                <a href="{{ route('super-admin.tenants.index') }}" class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-slate-900 dark:bg-white text-white dark:text-slate-900 text-sm font-semibold hover:bg-slate-800 dark:hover:bg-slate-100 transition shrink-0 shadow-sm">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
                    Kelola Sekolah
                </a>
            </div>

            {{-- Stat Cards --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="bg-white dark:bg-slate-800 rounded-xl border border-slate-200 dark:border-slate-700 p-5">
                    <div class="flex items-center gap-2 mb-3">
                        <div class="p-1.5 rounded-md bg-emerald-50 dark:bg-emerald-500/10">
                            <svg class="w-4 h-4 text-emerald-600 dark:text-emerald-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 21v-8.25M15.75 21v-8.25M8.25 21v-8.25M3 9l9-6 9 6m-1.5 12V10.332A48.36 48.36 0 0012 9.75c-2.551 0-5.056.2-7.5.582V21M3 21h18M12 6.75h.008v.008H12V6.75z"/></svg>
                        </div>
                        <span class="text-xs font-medium text-slate-500 dark:text-slate-400 uppercase tracking-wide">Total Sekolah</span>
                    </div>
                    <div class="text-3xl font-bold text-slate-900 dark:text-white">{{ $stats['total_tenants'] }}</div>
                    <div class="text-xs text-slate-500 dark:text-slate-400 mt-1">{{ $stats['active_tenants'] }} sekolah aktif</div>
                </div>

                <div class="bg-white dark:bg-slate-800 rounded-xl border border-slate-200 dark:border-slate-700 p-5">
                    <div class="flex items-center gap-2 mb-3">
                        <div class="p-1.5 rounded-md bg-blue-50 dark:bg-blue-500/10">
                            <svg class="w-4 h-4 text-blue-600 dark:text-blue-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z"/></svg>
                        </div>
                        <span class="text-xs font-medium text-slate-500 dark:text-slate-400 uppercase tracking-wide">Admin Sekolah</span>
                    </div>
                    <div class="text-3xl font-bold text-slate-900 dark:text-white">{{ $stats['total_admin_tenants'] }}</div>
                    <div class="text-xs text-slate-500 dark:text-slate-400 mt-1">Pengelola tenant terdaftar</div>
                </div>

                <div class="bg-white dark:bg-slate-800 rounded-xl border border-slate-200 dark:border-slate-700 p-5">
                    <div class="flex items-center gap-2 mb-3">
                        <div class="p-1.5 rounded-md bg-violet-50 dark:bg-violet-500/10">
                            <svg class="w-4 h-4 text-violet-600 dark:text-violet-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-1.997M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z"/></svg>
                        </div>
                        <span class="text-xs font-medium text-slate-500 dark:text-slate-400 uppercase tracking-wide">Total Siswa</span>
                    </div>
                    <div class="text-3xl font-bold text-slate-900 dark:text-white">{{ number_format($stats['total_students']) }}</div>
                    <div class="text-xs text-slate-500 dark:text-slate-400 mt-1">Seluruh jenjang sekolah</div>
                </div>

                <div class="bg-white dark:bg-slate-800 rounded-xl border border-slate-200 dark:border-slate-700 p-5">
                    <div class="flex items-center gap-2 mb-3">
                        <div class="p-1.5 rounded-md bg-amber-50 dark:bg-amber-500/10">
                            <svg class="w-4 h-4 text-amber-600 dark:text-amber-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18.75a60.07 60.07 0 0115.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 013 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 00-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 01-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 003 15h-.75M15 10.5a3 3 0 11-6 0 3 3 0 016 0zm3 0h.008v.008H18V10.5zm-12 0h.008v.008H6V10.5z"/></svg>
                        </div>
                        <span class="text-xs font-medium text-slate-500 dark:text-slate-400 uppercase tracking-wide">Saldo Platform</span>
                    </div>
                    <div class="text-2xl font-bold text-slate-900 dark:text-white">Rp {{ number_format($stats['total_savings'], 0, ',', '.') }}</div>
                    <div class="text-xs text-slate-500 dark:text-slate-400 mt-1">Akumulasi tabungan pelajar</div>
                </div>
            </div>

            {{-- Content Grid --}}
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                {{-- Distribusi Jenjang --}}
                <div class="bg-white dark:bg-slate-800 rounded-xl border border-slate-200 dark:border-slate-700 p-6">
                    <h3 class="text-sm font-semibold text-slate-900 dark:text-white mb-1">Distribusi Jenjang</h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mb-5">Sekolah per level</p>

                    @php
                        $maxLevel = max(1, max($stats['tenants_by_level']));
                        $levelColors = [
                            'SD' => 'bg-emerald-500',
                            'SMP' => 'bg-blue-500',
                            'SMA' => 'bg-violet-500',
                            'SMK' => 'bg-slate-500',
                            'Universitas' => 'bg-amber-500',
                        ];
                    @endphp
                    <div class="space-y-4">
                        @foreach($stats['tenants_by_level'] as $level => $count)
                            <div>
                                <div class="flex items-center justify-between mb-1.5">
                                    <span class="text-sm font-medium text-slate-700 dark:text-slate-300">{{ $level }}</span>
                                    <span class="text-sm font-semibold text-slate-900 dark:text-white tabular-nums">{{ $count }}</span>
                                </div>
                                <div class="w-full bg-slate-100 dark:bg-slate-700 rounded-full h-1.5">
                                    <div class="{{ $levelColors[$level] ?? 'bg-slate-400' }} h-1.5 rounded-full transition-all" style="width: {{ $count > 0 ? max(8, $count / $maxLevel * 100) : 0 }}%"></div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- Sekolah Terbaru --}}
                <div class="bg-white dark:bg-slate-800 rounded-xl border border-slate-200 dark:border-slate-700 p-6">
                    <div class="flex items-center justify-between mb-5">
                        <div>
                            <h3 class="text-sm font-semibold text-slate-900 dark:text-white">Sekolah Terbaru</h3>
                            <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">{{ count($recentTenants) }} terakhir ditambah</p>
                        </div>
                        <a href="{{ route('super-admin.tenants.index') }}" class="text-xs font-medium text-emerald-600 dark:text-emerald-400 hover:text-emerald-700 dark:hover:text-emerald-300 transition">Lihat Semua &rarr;</a>
                    </div>

                    <div class="space-y-2">
                        @forelse($recentTenants as $t)
                            <div class="flex items-center justify-between p-3 rounded-lg bg-slate-50 dark:bg-slate-700/50 border border-slate-100 dark:border-slate-600/50">
                                <div class="min-w-0">
                                    <div class="text-sm font-medium text-slate-900 dark:text-white truncate">{{ $t->name }}</div>
                                    <div class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">{{ $t->level->value }} &bull; {{ $t->school_code }}</div>
                                </div>
                                <span class="ml-3 shrink-0 px-2 py-0.5 rounded-md text-xs font-medium {{ $t->is_active ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400' : 'bg-rose-50 text-rose-700 dark:bg-rose-500/10 dark:text-rose-400' }}">
                                    {{ $t->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </div>
                        @empty
                            <p class="text-sm text-slate-400 dark:text-slate-500 text-center py-8">Belum ada sekolah terdaftar.</p>
                        @endforelse
                    </div>
                </div>

                {{-- Audit Trail --}}
                <div class="bg-white dark:bg-slate-800 rounded-xl border border-slate-200 dark:border-slate-700 p-6">
                    <div class="flex items-center justify-between mb-5">
                        <div>
                            <h3 class="text-sm font-semibold text-slate-900 dark:text-white">Audit Trail</h3>
                            <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Aktivitas terbaru</p>
                        </div>
                        <a href="{{ route('super-admin.audit-logs.index') }}" class="text-xs font-medium text-emerald-600 dark:text-emerald-400 hover:text-emerald-700 dark:hover:text-emerald-300 transition">Lihat Semua &rarr;</a>
                    </div>

                    <div class="space-y-2">
                        @forelse($recentAudits as $log)
                            <div class="p-3 rounded-lg bg-slate-50 dark:bg-slate-700/50 border border-slate-100 dark:border-slate-600/50">
                                <div class="flex items-center justify-between mb-1">
                                    <span class="font-mono text-xs font-medium text-slate-700 dark:text-slate-300 bg-slate-200 dark:bg-slate-600 px-1.5 py-0.5 rounded">{{ $log->event }}</span>
                                    <span class="text-xs text-slate-400 dark:text-slate-500">{{ $log->created_at?->diffForHumans() }}</span>
                                </div>
                                <div class="text-xs text-slate-500 dark:text-slate-400">
                                    {{ $log->actor?->name ?? 'System' }} &bull; {{ $log->tenant?->name ?? 'Global' }}
                                </div>
                            </div>
                        @empty
                            <p class="text-sm text-slate-400 dark:text-slate-500 text-center py-8">Belum ada audit log.</p>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
