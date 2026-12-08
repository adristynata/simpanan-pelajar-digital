<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Dashboard Admin Bank
        </h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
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
