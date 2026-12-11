<x-app-layout>
    <div class="py-6">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            {{-- Greeting Header --}}
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <h1 class="text-2xl font-bold text-slate-900 dark:text-gray-100">
                        Selamat {{ now()->format('H') < 12 ? 'pagi' : (now()->format('H') < 15 ? 'siang' : (now()->format('H') < 18 ? 'sore' : 'malam')) }}, {{ explode(' ', Auth::user()->name)[0] }}
                    </h1>
                    <p class="text-sm text-slate-500 dark:text-gray-400 mt-0.5">{{ Auth::user()->tenant?->name ?? 'Bank Anda' }} — Ringkasan aktivitas hari ini</p>
                </div>
                <div class="flex items-center gap-2">
                    <a href="{{ route('tenant.students.index') }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-emerald-600 text-white text-sm font-semibold hover:bg-emerald-700 shadow-sm shadow-emerald-200 dark:shadow-none transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
                        Tambah Siswa
                    </a>
                    <a href="{{ route('tenant.transactions.index') }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white dark:bg-gray-800 border border-slate-200 dark:border-gray-700 text-slate-700 dark:text-gray-300 text-sm font-semibold hover:bg-slate-50 dark:hover:bg-gray-700 transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 12h16.5m-16.5 3.75h16.5M3.75 19.5h16.5M5.625 4.5h12.75a1.875 1.875 0 010 3.75H5.625a1.875 1.875 0 010-3.75z"/></svg>
                        Transaksi
                    </a>
                </div>
            </div>

            @if (session('status'))
                <div class="px-4 py-3 rounded-xl bg-emerald-50 dark:bg-emerald-900/30 border border-emerald-200 dark:border-emerald-800 text-sm text-emerald-700 dark:text-emerald-300">
                    {{ session('status') }}
                </div>
            @endif

            {{-- Stat Cards --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                {{-- Total Saldo --}}
                <div class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-emerald-500 to-emerald-700 p-5 text-white shadow-lg shadow-emerald-200 dark:shadow-none">
                    <div class="absolute top-0 right-0 w-24 h-24 bg-white/10 rounded-full -translate-y-8 translate-x-8"></div>
                    <div class="relative">
                        <div class="flex items-center justify-between mb-3">
                            <span class="text-xs font-medium text-emerald-100 uppercase tracking-wide">Total Saldo</span>
                            <div class="p-2 bg-white/20 rounded-lg">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18.75a60.07 60.07 0 0115.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 013 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 00-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 01-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 003 15h-.75M15 10.5a3 3 0 11-6 0 3 3 0 016 0zm3 0h.008v.008H18V10.5zm-12 0h.008v.008H6V10.5z"/></svg>
                            </div>
                        </div>
                        <div class="text-2xl font-bold">Rp {{ number_format($totalBalance, 0, ',', '.') }}</div>
                        <div class="text-xs text-emerald-100 mt-1">Akumulasi tabungan {{ $totalStudents }} siswa</div>
                    </div>
                </div>

                {{-- Total Siswa --}}
                <div class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-blue-500 to-blue-700 p-5 text-white shadow-lg shadow-blue-200 dark:shadow-none">
                    <div class="absolute top-0 right-0 w-24 h-24 bg-white/10 rounded-full -translate-y-8 translate-x-8"></div>
                    <div class="relative">
                        <div class="flex items-center justify-between mb-3">
                            <span class="text-xs font-medium text-blue-100 uppercase tracking-wide">Total Siswa</span>
                            <div class="p-2 bg-white/20 rounded-lg">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-1.997M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z"/></svg>
                            </div>
                        </div>
                        <div class="text-3xl font-bold">{{ number_format($totalStudents) }}</div>
                        <div class="text-xs text-blue-100 mt-1">{{ $activeStudents }} siswa aktif</div>
                    </div>
                </div>

                {{-- Total Setoran --}}
                <div class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-green-500 to-green-700 p-5 text-white shadow-lg shadow-green-200 dark:shadow-none">
                    <div class="absolute top-0 right-0 w-24 h-24 bg-white/10 rounded-full -translate-y-8 translate-x-8"></div>
                    <div class="relative">
                        <div class="flex items-center justify-between mb-3">
                            <span class="text-xs font-medium text-green-100 uppercase tracking-wide">Total Setoran</span>
                            <div class="p-2 bg-white/20 rounded-lg">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 19.5v-15m0 0l-6.75 6.75M12 4.5l6.75 6.75"/></svg>
                            </div>
                        </div>
                        <div class="text-2xl font-bold">Rp {{ number_format($totalDeposits, 0, ',', '.') }}</div>
                        <div class="text-xs text-green-100 mt-1">Dana masuk keseluruhan</div>
                    </div>
                </div>

                {{-- Total Penarikan --}}
                <div class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-amber-500 to-orange-600 p-5 text-white shadow-lg shadow-amber-200 dark:shadow-none">
                    <div class="absolute top-0 right-0 w-24 h-24 bg-white/10 rounded-full -translate-y-8 translate-x-8"></div>
                    <div class="relative">
                        <div class="flex items-center justify-between mb-3">
                            <span class="text-xs font-medium text-amber-100 uppercase tracking-wide">Total Penarikan</span>
                            <div class="p-2 bg-white/20 rounded-lg">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m0 0l6.75-6.75M12 19.5l-6.75-6.75"/></svg>
                            </div>
                        </div>
                        <div class="text-2xl font-bold">Rp {{ number_format($totalWithdrawals, 0, ',', '.') }}</div>
                        <div class="text-xs text-amber-100 mt-1">Dana keluar keseluruhan</div>
                    </div>
                </div>
            </div>

            {{-- Theme + Transactions Grid --}}
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                {{-- Theme Management --}}
                <div class="bg-white dark:bg-gray-800 rounded-2xl border border-slate-200 dark:border-gray-700 shadow-sm p-6">
                    <div class="flex items-center gap-3 mb-4">
                        <div class="p-2 bg-purple-100 dark:bg-purple-500/15 rounded-lg">
                            <svg class="w-5 h-5 text-purple-600 dark:text-purple-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9.53 16.122a3 3 0 00-5.78 1.128 2.25 2.25 0 01-2.4 2.245 4.5 4.5 0 008.4-2.245c0-.399-.078-.78-.22-1.128zm0 0a15.998 15.998 0 003.388-1.62m-5.043-.025a15.994 15.994 0 011.622-3.395m3.42 3.42a15.995 15.995 0 004.764-4.648l3.876-5.814a1.151 1.151 0 00-1.597-1.597L14.146 6.32a15.996 15.996 0 00-4.649 4.763m3.42 3.42a6.776 6.776 0 00-3.42-3.42"/></svg>
                        </div>
                        <div>
                            <h3 class="text-sm font-bold text-slate-900 dark:text-gray-100">Tema Aplikasi</h3>
                            <p class="text-xs text-slate-500 dark:text-gray-400">Tampilan mobile siswa</p>
                        </div>
                    </div>

                    <div class="mb-4 px-3 py-2.5 rounded-xl bg-slate-50 dark:bg-gray-900 border border-slate-100 dark:border-gray-700">
                        <div class="text-xs text-slate-500 dark:text-gray-400 mb-0.5">Tema Aktif</div>
                        <div class="font-semibold text-slate-900 dark:text-gray-100">{{ $currentTheme?->name ?? 'Default (Standar)' }}</div>
                        @if($eventDate)
                            <div class="text-xs text-slate-400 dark:text-gray-500 mt-0.5">Aktif {{ $eventDate->copy()->subDays(7)->format('d M') }} — {{ $eventDate->format('d M Y') }}</div>
                        @endif
                    </div>

                    <form method="POST" action="{{ route('tenant.theme.update') }}" class="space-y-3">
                        @csrf
                        @method('PATCH')
                        <div>
                            <label for="theme_id" class="block text-xs font-medium text-slate-700 dark:text-gray-300 mb-1">Ganti Tema</label>
                            <select id="theme_id" name="theme_id" class="w-full rounded-lg border-slate-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 text-sm focus:border-emerald-500 focus:ring-emerald-500">
                                <option value="" @selected($currentTheme === null)>Default (Standar)</option>
                                @foreach($themes as $theme)
                                    <option value="{{ $theme->id }}" @selected($currentTheme?->id === $theme->id)>{{ $theme->name }}</option>
                                @endforeach
                            </select>
                            @error('theme_id')
                                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label for="event_date" class="block text-xs font-medium text-slate-700 dark:text-gray-300 mb-1">Hari H Event</label>
                            <input id="event_date" name="event_date" type="date" min="{{ now()->toDateString() }}"
                                   value="{{ old('event_date', $eventDate?->toDateString() ?? '') }}"
                                   class="w-full rounded-lg border-slate-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 text-sm focus:border-emerald-500 focus:ring-emerald-500" />
                            @error('event_date')
                                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>
                        <button type="submit" class="w-full px-4 py-2.5 rounded-xl bg-emerald-600 text-white text-sm font-semibold hover:bg-emerald-700 transition shadow-sm">
                            Terapkan Tema
                        </button>
                    </form>
                </div>

                {{-- Recent Transactions --}}
                <div class="lg:col-span-2 bg-white dark:bg-gray-800 rounded-2xl border border-slate-200 dark:border-gray-700 shadow-sm p-6">
                    <div class="flex items-center justify-between mb-5">
                        <div class="flex items-center gap-3">
                            <div class="p-2 bg-emerald-100 dark:bg-emerald-500/15 rounded-lg">
                                <svg class="w-5 h-5 text-emerald-600 dark:text-emerald-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v12m-3-2.818l.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            </div>
                            <div>
                                <h3 class="text-sm font-bold text-slate-900 dark:text-gray-100">Transaksi Terbaru</h3>
                                <p class="text-xs text-slate-500 dark:text-gray-400">{{ count($recentTransactions) }} transaksi terakhir</p>
                            </div>
                        </div>
                        <a href="{{ route('tenant.transactions.index') }}" class="text-xs text-emerald-600 dark:text-emerald-400 font-semibold hover:underline">Lihat Semua &rarr;</a>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead>
                                <tr class="border-b border-slate-100 dark:border-gray-700">
                                    <th class="text-left text-xs font-medium text-slate-500 dark:text-gray-400 uppercase tracking-wide pb-3">Siswa</th>
                                    <th class="text-left text-xs font-medium text-slate-500 dark:text-gray-400 uppercase tracking-wide pb-3">Tipe</th>
                                    <th class="text-right text-xs font-medium text-slate-500 dark:text-gray-400 uppercase tracking-wide pb-3">Nominal</th>
                                    <th class="text-right text-xs font-medium text-slate-500 dark:text-gray-400 uppercase tracking-wide pb-3 hidden sm:table-cell">Waktu</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-50 dark:divide-gray-700/50">
                                @forelse($recentTransactions as $t)
                                    <tr class="group hover:bg-slate-50 dark:hover:bg-gray-700/30 transition">
                                        <td class="py-3 pr-3">
                                            <div class="font-medium text-slate-900 dark:text-gray-100">{{ $t->student?->full_name ?? 'Siswa terhapus' }}</div>
                                            <div class="text-xs text-slate-400 dark:text-gray-500">{{ $t->student?->nis }}</div>
                                        </td>
                                        <td class="py-3 pr-3">
                                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-semibold {{ $t->type->value === 'deposit' ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300' : 'bg-rose-50 text-rose-700 dark:bg-rose-500/15 dark:text-rose-300' }}">
                                                @if($t->type->value === 'deposit')
                                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 19.5v-15m0 0l-6.75 6.75M12 4.5l6.75 6.75"/></svg>
                                                @else
                                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m0 0l6.75-6.75M12 19.5l-6.75-6.75"/></svg>
                                                @endif
                                                {{ $t->type->label() }}
                                            </span>
                                        </td>
                                        <td class="py-3 pr-3 text-right">
                                            <span class="font-semibold {{ $t->type->value === 'deposit' ? 'text-emerald-700 dark:text-emerald-400' : 'text-rose-700 dark:text-rose-400' }}">
                                                {{ $t->type->value === 'deposit' ? '+' : '-' }} Rp {{ number_format((float) $t->amount, 0, ',', '.') }}
                                            </span>
                                        </td>
                                        <td class="py-3 text-right hidden sm:table-cell">
                                            <span class="text-xs text-slate-400 dark:text-gray-500">{{ $t->transacted_at?->diffForHumans() }}</span>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="py-8 text-center text-sm text-slate-400 dark:text-gray-500">Belum ada transaksi.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
