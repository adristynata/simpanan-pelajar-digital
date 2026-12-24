<x-app-layout>
    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            {{-- Greeting Header --}}
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 bg-white dark:bg-slate-800 rounded-2xl border border-slate-200/80 dark:border-slate-700 p-5 sm:p-6 shadow-sm">
                <div class="flex items-center gap-4">
                    <div class="h-14 w-14 rounded-2xl bg-emerald-50 dark:bg-slate-700/80 p-2 ring-1 ring-emerald-100 dark:ring-slate-600 shrink-0 flex items-center justify-center">
                        <img src="{{ asset('images/simpel-logo.png') }}" alt="Maskot SimPel" class="h-full w-full object-contain" />
                    </div>
                    <div>
                        <h1 class="text-xl sm:text-2xl font-bold text-slate-900 dark:text-white tracking-tight">
                            Selamat {{ now()->format('H') < 12 ? 'pagi' : (now()->format('H') < 15 ? 'siang' : (now()->format('H') < 18 ? 'sore' : 'malam')) }}, {{ explode(' ', Auth::user()->name)[0] }}
                        </h1>
                        <p class="text-sm text-slate-500 dark:text-slate-400 mt-0.5">{{ Auth::user()->tenant?->name ?? 'Bank Anda' }} &mdash; Ringkasan aktivitas hari ini</p>
                    </div>
                </div>
                <div class="flex items-center gap-2.5 shrink-0">
                    <a href="{{ route('tenant.students.index') }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-emerald-600 text-white text-sm font-semibold hover:bg-emerald-700 transition shadow-sm">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
                        Tambah Siswa
                    </a>
                    <a href="{{ route('tenant.transactions.index') }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-300 text-sm font-semibold hover:bg-slate-50 dark:hover:bg-slate-700 transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 12h16.5m-16.5 3.75h16.5M3.75 19.5h16.5M5.625 4.5h12.75a1.875 1.875 0 010 3.75H5.625a1.875 1.875 0 010-3.75z"/></svg>
                        Transaksi
                    </a>
                </div>
            </div>

            @if (session('status'))
                <div class="px-4 py-3 rounded-lg bg-emerald-50 dark:bg-emerald-500/10 border border-emerald-200 dark:border-emerald-500/20 text-sm text-emerald-700 dark:text-emerald-400">
                    {{ session('status') }}
                </div>
            @endif

            {{-- Stat Cards --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="bg-white dark:bg-slate-800 rounded-xl border border-slate-200 dark:border-slate-700 p-5">
                    <div class="flex items-center gap-2 mb-3">
                        <div class="p-1.5 rounded-md bg-emerald-50 dark:bg-emerald-500/10">
                            <svg class="w-4 h-4 text-emerald-600 dark:text-emerald-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18.75a60.07 60.07 0 0115.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 013 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 00-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 01-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 003 15h-.75M15 10.5a3 3 0 11-6 0 3 3 0 016 0zm3 0h.008v.008H18V10.5zm-12 0h.008v.008H6V10.5z"/></svg>
                        </div>
                        <span class="text-xs font-medium text-slate-500 dark:text-slate-400 uppercase tracking-wide">Total Saldo</span>
                    </div>
                    <div class="text-2xl font-bold text-slate-900 dark:text-white">Rp {{ number_format($totalBalance, 0, ',', '.') }}</div>
                    <div class="text-xs text-slate-500 dark:text-slate-400 mt-1">Akumulasi tabungan {{ $totalStudents }} siswa</div>
                </div>

                <div class="bg-white dark:bg-slate-800 rounded-xl border border-slate-200 dark:border-slate-700 p-5">
                    <div class="flex items-center gap-2 mb-3">
                        <div class="p-1.5 rounded-md bg-blue-50 dark:bg-blue-500/10">
                            <svg class="w-4 h-4 text-blue-600 dark:text-blue-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-1.997M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z"/></svg>
                        </div>
                        <span class="text-xs font-medium text-slate-500 dark:text-slate-400 uppercase tracking-wide">Total Siswa</span>
                    </div>
                    <div class="text-3xl font-bold text-slate-900 dark:text-white">{{ number_format($totalStudents) }}</div>
                    <div class="text-xs text-slate-500 dark:text-slate-400 mt-1">{{ $activeStudents }} siswa aktif</div>
                </div>

                <div class="bg-white dark:bg-slate-800 rounded-xl border border-slate-200 dark:border-slate-700 p-5">
                    <div class="flex items-center gap-2 mb-3">
                        <div class="p-1.5 rounded-md bg-emerald-50 dark:bg-emerald-500/10">
                            <svg class="w-4 h-4 text-emerald-600 dark:text-emerald-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 19.5v-15m0 0l-6.75 6.75M12 4.5l6.75 6.75"/></svg>
                        </div>
                        <span class="text-xs font-medium text-slate-500 dark:text-slate-400 uppercase tracking-wide">Total Setoran</span>
                    </div>
                    <div class="text-2xl font-bold text-slate-900 dark:text-white">Rp {{ number_format($totalDeposits, 0, ',', '.') }}</div>
                    <div class="text-xs text-slate-500 dark:text-slate-400 mt-1">Dana masuk keseluruhan</div>
                </div>

                <div class="bg-white dark:bg-slate-800 rounded-xl border border-slate-200 dark:border-slate-700 p-5">
                    <div class="flex items-center gap-2 mb-3">
                        <div class="p-1.5 rounded-md bg-rose-50 dark:bg-rose-500/10">
                            <svg class="w-4 h-4 text-rose-600 dark:text-rose-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m0 0l6.75-6.75M12 19.5l-6.75-6.75"/></svg>
                        </div>
                        <span class="text-xs font-medium text-slate-500 dark:text-slate-400 uppercase tracking-wide">Total Penarikan</span>
                    </div>
                    <div class="text-2xl font-bold text-slate-900 dark:text-white">Rp {{ number_format($totalWithdrawals, 0, ',', '.') }}</div>
                    <div class="text-xs text-slate-500 dark:text-slate-400 mt-1">Dana keluar keseluruhan</div>
                </div>
            </div>

            {{-- Content Grid --}}
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                {{-- Theme Management --}}
                <div class="bg-white dark:bg-slate-800 rounded-xl border border-slate-200 dark:border-slate-700 p-6">
                    <h3 class="text-sm font-semibold text-slate-900 dark:text-white mb-1">Tema Aplikasi</h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mb-5">Tampilan mobile siswa</p>

                    <div class="mb-5 p-3 rounded-lg bg-slate-50 dark:bg-slate-700/50 border border-slate-100 dark:border-slate-600/50">
                        <div class="text-xs text-slate-500 dark:text-slate-400 mb-0.5">Tema Aktif</div>
                        <div class="text-sm font-semibold text-slate-900 dark:text-white">{{ $currentTheme?->name ?? 'Default (Standar)' }}</div>
                        @if($eventDate)
                            <div class="text-xs text-slate-400 dark:text-slate-500 mt-0.5">Aktif {{ $eventDate->copy()->subDays(7)->format('d M') }} — {{ $eventDate->format('d M Y') }}</div>
                        @endif
                    </div>

                    <form method="POST" action="{{ route('tenant.theme.update') }}" class="space-y-3">
                        @csrf
                        @method('PATCH')
                        <div>
                            <label for="theme_id" class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Ganti Tema</label>
                            <select id="theme_id" name="theme_id" class="w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-700 dark:text-white text-sm focus:border-emerald-500 focus:ring-emerald-500">
                                <option value="" @selected($currentTheme === null)>Default (Standar)</option>
                                @foreach($themes as $theme)
                                    <option value="{{ $theme->id }}" @selected($currentTheme?->id === $theme->id)>{{ $theme->name }}</option>
                                @endforeach
                            </select>
                            @error('theme_id')
                                <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label for="event_date" class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Hari H Event</label>
                            <input id="event_date" name="event_date" type="date" min="{{ now()->toDateString() }}"
                                   value="{{ old('event_date', $eventDate?->toDateString() ?? '') }}"
                                   class="w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-700 dark:text-white text-sm focus:border-emerald-500 focus:ring-emerald-500" />
                            @error('event_date')
                                <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                            @enderror
                        </div>
                        <button type="submit" class="w-full px-4 py-2.5 rounded-lg bg-emerald-600 text-white text-sm font-medium hover:bg-emerald-700 transition">
                            Terapkan Tema
                        </button>
                    </form>
                </div>

                {{-- Recent Transactions --}}
                <div class="lg:col-span-2 bg-white dark:bg-slate-800 rounded-xl border border-slate-200 dark:border-slate-700 p-6">
                    <div class="flex items-center justify-between mb-5">
                        <div>
                            <h3 class="text-sm font-semibold text-slate-900 dark:text-white">Transaksi Terbaru</h3>
                            <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">{{ count($recentTransactions) }} transaksi terakhir</p>
                        </div>
                        <a href="{{ route('tenant.transactions.index') }}" class="text-xs font-medium text-emerald-600 dark:text-emerald-400 hover:text-emerald-700 dark:hover:text-emerald-300 transition">Lihat Semua &rarr;</a>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead>
                                <tr class="border-b border-slate-200 dark:border-slate-700">
                                    <th class="text-left text-xs font-medium text-slate-500 dark:text-slate-400 uppercase tracking-wide pb-3">Siswa</th>
                                    <th class="text-left text-xs font-medium text-slate-500 dark:text-slate-400 uppercase tracking-wide pb-3">Tipe</th>
                                    <th class="text-right text-xs font-medium text-slate-500 dark:text-slate-400 uppercase tracking-wide pb-3">Nominal</th>
                                    <th class="text-right text-xs font-medium text-slate-500 dark:text-slate-400 uppercase tracking-wide pb-3 hidden sm:table-cell">Waktu</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-slate-700">
                                @forelse($recentTransactions as $t)
                                    <tr class="hover:bg-slate-50 dark:hover:bg-slate-700/30 transition">
                                        <td class="py-3 pr-4">
                                            <div class="font-medium text-slate-900 dark:text-white text-sm">{{ $t->student?->full_name ?? 'Siswa terhapus' }}</div>
                                            <div class="text-xs text-slate-500 dark:text-slate-400">{{ $t->student?->nis }}</div>
                                        </td>
                                        <td class="py-3 pr-4">
                                            <span class="inline-flex items-center gap-1 px-2 py-1 rounded-md text-xs font-medium {{ $t->type->value === 'deposit' ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400' : 'bg-rose-50 text-rose-700 dark:bg-rose-500/10 dark:text-rose-400' }}">
                                                {{ $t->type->label() }}
                                            </span>
                                        </td>
                                        <td class="py-3 pr-4 text-right">
                                            <span class="font-semibold text-sm {{ $t->type->value === 'deposit' ? 'text-emerald-700 dark:text-emerald-400' : 'text-rose-700 dark:text-rose-400' }}">
                                                {{ $t->type->value === 'deposit' ? '+' : '-' }} Rp {{ number_format((float) $t->amount, 0, ',', '.') }}
                                            </span>
                                        </td>
                                        <td class="py-3 text-right hidden sm:table-cell">
                                            <span class="text-xs text-slate-400 dark:text-slate-500">{{ $t->transacted_at?->diffForHumans() }}</span>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="py-8 text-center text-sm text-slate-400 dark:text-slate-500">Belum ada transaksi.</td>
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
