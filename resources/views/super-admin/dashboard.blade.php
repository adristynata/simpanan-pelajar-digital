<x-app-layout>
    <div class="py-6">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            {{-- Greeting Header --}}
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <h1 class="text-2xl font-bold text-slate-900 dark:text-gray-100">
                        Selamat {{ now()->format('H') < 12 ? 'pagi' : (now()->format('H') < 15 ? 'siang' : (now()->format('H') < 18 ? 'sore' : 'malam')) }}, {{ explode(' ', Auth::user()->name)[0] }}
                    </h1>
                    <p class="text-sm text-slate-500 dark:text-gray-400 mt-0.5">Monitoring platform SimPel — {{ $stats['total_tenants'] }} sekolah terdaftar</p>
                </div>
                <a href="{{ route('super-admin.tenants.index') }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-blue-700 text-white text-sm font-semibold hover:bg-blue-800 shadow-sm shadow-blue-200 dark:shadow-none transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
                    Kelola Sekolah
                </a>
            </div>

            {{-- Stat Cards --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                {{-- Total Sekolah --}}
                <div class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-blue-500 to-blue-700 p-5 text-white shadow-lg shadow-blue-200 dark:shadow-none">
                    <div class="absolute top-0 right-0 w-24 h-24 bg-white/10 rounded-full -translate-y-8 translate-x-8"></div>
                    <div class="relative">
                        <div class="flex items-center justify-between mb-3">
                            <span class="text-xs font-medium text-blue-100 uppercase tracking-wide">Total Sekolah</span>
                            <div class="p-2 bg-white/20 rounded-lg">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 21v-8.25M15.75 21v-8.25M8.25 21v-8.25M3 9l9-6 9 6m-1.5 12V10.332A48.36 48.36 0 0012 9.75c-2.551 0-5.056.2-7.5.582V21M3 21h18M12 6.75h.008v.008H12V6.75z"/></svg>
                            </div>
                        </div>
                        <div class="text-3xl font-bold">{{ $stats['total_tenants'] }}</div>
                        <div class="text-xs text-blue-100 mt-1">{{ $stats['active_tenants'] }} sekolah aktif</div>
                    </div>
                </div>

                {{-- Admin Sekolah --}}
                <div class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-indigo-500 to-indigo-700 p-5 text-white shadow-lg shadow-indigo-200 dark:shadow-none">
                    <div class="absolute top-0 right-0 w-24 h-24 bg-white/10 rounded-full -translate-y-8 translate-x-8"></div>
                    <div class="relative">
                        <div class="flex items-center justify-between mb-3">
                            <span class="text-xs font-medium text-indigo-100 uppercase tracking-wide">Admin Sekolah</span>
                            <div class="p-2 bg-white/20 rounded-lg">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z"/></svg>
                            </div>
                        </div>
                        <div class="text-3xl font-bold">{{ $stats['total_admin_tenants'] }}</div>
                        <div class="text-xs text-indigo-100 mt-1">Pengelola tenant terdaftar</div>
                    </div>
                </div>

                {{-- Total Siswa --}}
                <div class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-emerald-500 to-emerald-700 p-5 text-white shadow-lg shadow-emerald-200 dark:shadow-none">
                    <div class="absolute top-0 right-0 w-24 h-24 bg-white/10 rounded-full -translate-y-8 translate-x-8"></div>
                    <div class="relative">
                        <div class="flex items-center justify-between mb-3">
                            <span class="text-xs font-medium text-emerald-100 uppercase tracking-wide">Total Siswa</span>
                            <div class="p-2 bg-white/20 rounded-lg">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-1.997M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z"/></svg>
                            </div>
                        </div>
                        <div class="text-3xl font-bold">{{ number_format($stats['total_students']) }}</div>
                        <div class="text-xs text-emerald-100 mt-1">Seluruh jenjang sekolah</div>
                    </div>
                </div>

                {{-- Total Saldo Platform --}}
                <div class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-amber-500 to-orange-600 p-5 text-white shadow-lg shadow-amber-200 dark:shadow-none">
                    <div class="absolute top-0 right-0 w-24 h-24 bg-white/10 rounded-full -translate-y-8 translate-x-8"></div>
                    <div class="relative">
                        <div class="flex items-center justify-between mb-3">
                            <span class="text-xs font-medium text-amber-100 uppercase tracking-wide">Saldo Platform</span>
                            <div class="p-2 bg-white/20 rounded-lg">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18.75a60.07 60.07 0 0115.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 013 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 00-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 01-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 003 15h-.75M15 10.5a3 3 0 11-6 0 3 3 0 016 0zm3 0h.008v.008H18V10.5zm-12 0h.008v.008H6V10.5z"/></svg>
                            </div>
                        </div>
                        <div class="text-2xl font-bold">Rp {{ number_format($stats['total_savings'], 0, ',', '.') }}</div>
                        <div class="text-xs text-amber-100 mt-1">Akumulasi tabungan pelajar</div>
                    </div>
                </div>
            </div>

            {{-- School Distribution + Quick Actions --}}
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                {{-- Distribusi Sekolah --}}
                <div class="bg-white dark:bg-gray-800 rounded-2xl border border-slate-200 dark:border-gray-700 shadow-sm p-6">
                    <div class="flex items-center gap-3 mb-5">
                        <div class="p-2 bg-blue-100 dark:bg-blue-500/15 rounded-lg">
                            <svg class="w-5 h-5 text-blue-600 dark:text-blue-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z"/></svg>
                        </div>
                        <div>
                            <h3 class="text-sm font-bold text-slate-900 dark:text-gray-100">Distribusi Jenjang</h3>
                            <p class="text-xs text-slate-500 dark:text-gray-400">Sekolah per level</p>
                        </div>
                    </div>

                    <div class="space-y-3">
                        @php
                            $maxLevel = max(1, max($stats['tenants_by_level']));
                            $levelColors = [
                                'SD' => 'bg-emerald-500',
                                'SMP' => 'bg-blue-500',
                                'SMA' => 'bg-indigo-500',
                                'SMK' => 'bg-purple-500',
                                'Universitas' => 'bg-amber-500',
                            ];
                        @endphp
                        @foreach($stats['tenants_by_level'] as $level => $count)
                            <div>
                                <div class="flex items-center justify-between mb-1">
                                    <span class="text-sm font-medium text-slate-700 dark:text-gray-300">{{ $level }}</span>
                                    <span class="text-sm font-bold text-slate-900 dark:text-gray-100">{{ $count }}</span>
                                </div>
                                <div class="w-full bg-slate-100 dark:bg-gray-700 rounded-full h-2">
                                    <div class="{{ $levelColors[$level] ?? 'bg-slate-500' }} h-2 rounded-full transition-all" style="width: {{ $maxLevel > 0 ? ($count / $maxLevel * 100) : 0 }}%"></div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- Sekolah Terbaru --}}
                <div class="bg-white dark:bg-gray-800 rounded-2xl border border-slate-200 dark:border-gray-700 shadow-sm p-6">
                    <div class="flex items-center justify-between mb-5">
                        <div class="flex items-center gap-3">
                            <div class="p-2 bg-emerald-100 dark:bg-emerald-500/15 rounded-lg">
                                <svg class="w-5 h-5 text-emerald-600 dark:text-emerald-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 21v-8.25M15.75 21v-8.25M8.25 21v-8.25M3 9l9-6 9 6m-1.5 12V10.332A48.36 48.36 0 0012 9.75c-2.551 0-5.056.2-7.5.582V21M3 21h18M12 6.75h.008v.008H12V6.75z"/></svg>
                            </div>
                            <div>
                                <h3 class="text-sm font-bold text-slate-900 dark:text-gray-100">Sekolah Terbaru</h3>
                                <p class="text-xs text-slate-500 dark:text-gray-400">{{ count($recentTenants) }} terakhir ditambah</p>
                            </div>
                        </div>
                        <a href="{{ route('super-admin.tenants.index') }}" class="text-xs text-blue-600 dark:text-blue-400 font-semibold hover:underline">Lihat Semua &rarr;</a>
                    </div>

                    <div class="space-y-3">
                        @forelse($recentTenants as $t)
                            <div class="flex items-center justify-between p-3 rounded-xl bg-slate-50 dark:bg-gray-900 border border-slate-100 dark:border-gray-700 hover:border-slate-200 dark:hover:border-gray-600 transition">
                                <div>
                                    <div class="font-medium text-sm text-slate-900 dark:text-gray-100">{{ $t->name }}</div>
                                    <div class="text-xs text-slate-400 dark:text-gray-500">{{ $t->level->value }} • {{ $t->school_code }}</div>
                                </div>
                                <span class="px-2.5 py-1 rounded-full text-xs font-semibold {{ $t->is_active ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300' : 'bg-rose-50 text-rose-700 dark:bg-rose-500/15 dark:text-rose-300' }}">
                                    {{ $t->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </div>
                        @empty
                            <p class="text-sm text-slate-400 dark:text-gray-500 text-center py-6">Belum ada sekolah terdaftar.</p>
                        @endforelse
                    </div>
                </div>

                {{-- Audit Trail Terbaru --}}
                <div class="bg-white dark:bg-gray-800 rounded-2xl border border-slate-200 dark:border-gray-700 shadow-sm p-6">
                    <div class="flex items-center justify-between mb-5">
                        <div class="flex items-center gap-3">
                            <div class="p-2 bg-amber-100 dark:bg-amber-500/15 rounded-lg">
                                <svg class="w-5 h-5 text-amber-600 dark:text-amber-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 002.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 00-1.123-.08m-5.801 0c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 00.75-.75 2.25 2.25 0 00-.1-.664m-5.8 0A2.251 2.251 0 0113.5 2.25H15c1.012 0 1.867.668 2.15 1.586m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.01 8.25 4.973 8.25 6.108V8.25m0 0H4.875c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V9.375c0-.621-.504-1.125-1.125-1.125H8.25zM6.75 12h.008v.008H6.75V12zm0 3h.008v.008H6.75V15zm0 3h.008v.008H6.75V18z"/></svg>
                            </div>
                            <div>
                                <h3 class="text-sm font-bold text-slate-900 dark:text-gray-100">Audit Trail</h3>
                                <p class="text-xs text-slate-500 dark:text-gray-400">Aktivitas terbaru</p>
                            </div>
                        </div>
                        <a href="{{ route('super-admin.audit-logs.index') }}" class="text-xs text-blue-600 dark:text-blue-400 font-semibold hover:underline">Lihat Semua &rarr;</a>
                    </div>

                    <div class="space-y-2.5">
                        @forelse($recentAudits as $log)
                            <div class="p-3 rounded-xl bg-slate-50 dark:bg-gray-900 border border-slate-100 dark:border-gray-700">
                                <div class="flex items-center justify-between mb-1">
                                    <span class="font-mono text-xs font-semibold text-slate-800 dark:text-gray-200 bg-slate-200 dark:bg-gray-700 px-2 py-0.5 rounded">{{ $log->event }}</span>
                                    <span class="text-xs text-slate-400 dark:text-gray-500">{{ $log->created_at?->diffForHumans() }}</span>
                                </div>
                                <div class="text-xs text-slate-500 dark:text-gray-400">
                                    {{ $log->actor?->name ?? 'System' }} • {{ $log->tenant?->name ?? 'Global' }}
                                </div>
                            </div>
                        @empty
                            <p class="text-sm text-slate-400 dark:text-gray-500 text-center py-6">Belum ada audit log.</p>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
