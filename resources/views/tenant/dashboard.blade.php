<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-slate-900 leading-tight">
            Dashboard Admin Bank
        </h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if (session('status'))
                <div class="px-4 py-3 rounded-lg bg-emerald-50 border border-emerald-200 text-sm text-emerald-700">
                    {{ session('status') }}
                </div>
            @endif
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
                    <div class="text-xs font-semibold uppercase text-slate-500">Total Saldo Bank</div>
                    <div class="text-2xl font-bold text-emerald-700 mt-1">Rp {{ number_format($totalBalance, 0, ',', '.') }}</div>
                    <div class="text-xs text-slate-500 mt-1">Akumulasi tabungan seluruh siswa</div>
                </div>
                <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
                    <div class="text-xs font-semibold uppercase text-slate-500">Total Siswa</div>
                    <div class="text-3xl font-bold text-slate-900 mt-1">{{ number_format($totalStudents) }}</div>
                    <div class="text-xs text-emerald-600 mt-1">{{ $activeStudents }} siswa aktif</div>
                </div>
                <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
                    <div class="text-xs font-semibold uppercase text-slate-500">Total Setoran</div>
                    <div class="text-2xl font-bold text-slate-900 mt-1">Rp {{ number_format($totalDeposits, 0, ',', '.') }}</div>
                    <div class="text-xs text-slate-500 mt-1">Dana masuk keseluruhan</div>
                </div>
                <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
                    <div class="text-xs font-semibold uppercase text-slate-500">Total Penarikan</div>
                    <div class="text-2xl font-bold text-slate-900 mt-1">Rp {{ number_format($totalWithdrawals, 0, ',', '.') }}</div>
                    <div class="text-xs text-slate-500 mt-1">Dana keluar keseluruhan</div>
                </div>
            </div>

            <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-sm font-bold text-slate-800">Tema Aplikasi Mobile</h3>
                    <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-indigo-50 text-indigo-700">
                        {{ $currentTheme?->name ?? 'Default (Standar)' }}
                    </span>
                </div>
                <p class="text-xs text-slate-500 mb-4">Tema yang dipilih berlaku untuk tampilan aplikasi mobile seluruh akun siswa di bank ini, mulai 7 hari sebelum hari H sampai hari H.</p>

                <form method="POST" action="{{ route('tenant.theme.update') }}" class="space-y-4">
                    @csrf
                    @method('PATCH')
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 sm:items-start">
                        <div>
                            <label for="theme_id" class="block text-xs font-medium text-slate-700 mb-1">Pilih Tema</label>
                            <select id="theme_id" name="theme_id" class="w-full rounded-lg border-slate-300 text-sm focus:border-emerald-500 focus:ring-emerald-500">
                                <option value="" @selected($currentTheme === null)>Default (Standar) — tampilan bawaan</option>
                                @foreach($themes as $theme)
                                    <option value="{{ $theme->id }}" @selected($currentTheme?->id === $theme->id)>
                                        {{ $theme->name }}
                                    </option>
                                @endforeach
                            </select>
                            @error('theme_id')
                                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label for="event_date" class="block text-xs font-medium text-slate-700 mb-1">Hari H Event (contoh: tanggal Natal)</label>
                            <input id="event_date" name="event_date" type="date" min="{{ now()->toDateString() }}"
                                   value="{{ old('event_date', $eventDate?->toDateString() ?? '') }}"
                                   class="w-full rounded-lg border-slate-300 text-sm focus:border-emerald-500 focus:ring-emerald-500" />
                            @error('event_date')
                                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                            @enderror
                            <p class="text-[11px] text-slate-400 mt-1">Tema aktif 7 hari sebelum hari H sampai hari H. Kosongkan jika pilih Default.</p>
                        </div>
                    </div>
                    <div>
                        <button type="submit" class="px-4 py-2 rounded-lg bg-emerald-600 text-white text-sm font-semibold hover:bg-emerald-700 transition">
                            Terapkan Tema
                        </button>
                    </div>
                </form>

                @if($currentTheme)
                    <div class="mt-4 flex items-center gap-3 text-xs text-slate-500">
                        @if($currentTheme->imageUrl())
                            <img src="{{ $currentTheme->imageUrl() }}" alt="{{ $currentTheme->name }}" class="h-10 w-10 rounded-lg object-cover border border-slate-200" />
                        @endif
                        <div>
                            <div class="font-semibold text-slate-700">Tema aktif: {{ $currentTheme->name }}</div>
                            @if($currentTheme->description)
                                <div>{{ $currentTheme->description }}</div>
                            @endif
                            @if($eventDate)
                                <div class="mt-0.5 text-slate-400">
                                    Aktif {{ $eventDate->copy()->subDays(7)->format('d M Y') }} s.d. {{ $eventDate->format('d M Y') }}
                                </div>
                            @endif
                        </div>
                    </div>
                @endif
            </div>

            <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-sm font-bold text-slate-800">Transaksi Terbaru</h3>
                    <a href="{{ route('tenant.transactions.index') }}" class="text-xs text-emerald-600 font-semibold hover:underline">Lihat Semua</a>
                </div>
                <div class="divide-y divide-slate-100 text-sm">
                    @forelse($recentTransactions as $t)
                        <div class="py-2.5 flex items-center justify-between gap-3">
                            <div class="flex items-center gap-3">
                                <span class="px-2 py-0.5 rounded-full text-xs font-semibold {{ $t->type->value === 'deposit' ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' }}">
                                    {{ $t->type->label() }}
                                </span>
                                <div>
                                    <div class="font-semibold text-slate-800">{{ $t->student?->full_name ?? 'Siswa terhapus' }}</div>
                                    <div class="text-xs text-slate-500">{{ $t->student?->nis }} • {{ $t->recorder?->name ?? 'System' }}</div>
                                </div>
                            </div>
                            <div class="text-right">
                                <div class="font-semibold {{ $t->type->value === 'deposit' ? 'text-emerald-700' : 'text-rose-700' }}">
                                    {{ $t->type->value === 'deposit' ? '+' : '-' }} Rp {{ number_format((float) $t->amount, 0, ',', '.') }}
                                </div>
                                <div class="text-xs text-slate-400">{{ $t->transacted_at?->diffForHumans() }}</div>
                            </div>
                        </div>
                    @empty
                        <p class="text-slate-500 text-xs py-4">Belum ada transaksi.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
