<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="text-xl font-semibold text-gray-800">Riwayat Transaksi</h2>
            <a href="{{ route('tenant.transactions.create') }}"
               class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700">
                + Setor / Tarik
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl space-y-4 px-4 sm:px-6 lg:px-8">

            @if (session('status'))
                <div class="rounded-lg bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                    {{ session('status') }}
                </div>
            @endif

            <form method="GET" action="{{ route('tenant.transactions.export') }}"
                  class="flex flex-wrap items-end gap-3 rounded-xl bg-white p-4 shadow-sm">
                <div>
                    <label class="block text-xs font-semibold uppercase text-gray-500">Dari</label>
                    <input type="date" name="from" class="mt-1 rounded-lg border-gray-300 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase text-gray-500">Sampai</label>
                    <input type="date" name="to" class="mt-1 rounded-lg border-gray-300 text-sm">
                </div>
                <button type="submit" class="rounded-lg bg-slate-800 px-4 py-2 text-sm font-semibold text-white">
                    Unduh CSV
                </button>
            </form>

            <div class="overflow-x-auto rounded-xl bg-white shadow-sm">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-left text-xs font-semibold uppercase text-gray-500">
                        <tr>
                            <th class="px-6 py-3">Waktu</th>
                            <th class="px-6 py-3">Referensi</th>
                            <th class="px-6 py-3">Siswa</th>
                            <th class="px-6 py-3">Jenis</th>
                            <th class="px-6 py-3 text-right">Nominal</th>
                            <th class="px-6 py-3 text-right">Saldo Akhir</th>
                            <th class="px-6 py-3">Dicatat oleh</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($transactions as $trx)
                            <tr>
                                <td class="px-6 py-4 text-gray-600">{{ $trx->transacted_at?->format('d/m/Y H:i') }}</td>
                                <td class="px-6 py-4 font-mono text-xs text-gray-700">{{ $trx->reference_number }}</td>
                                <td class="px-6 py-4 text-gray-900">
                                    {{ $trx->student?->full_name }}
                                    <span class="block text-xs text-gray-500">{{ $trx->student?->nis }}</span>
                                </td>
                                <td class="px-6 py-4">
                                    @if ($trx->type->value === 'deposit')
                                        <span class="rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700">Setoran</span>
                                    @else
                                        <span class="rounded-full bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-700">Penarikan</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-right font-medium text-gray-900">
                                    Rp {{ number_format((float) $trx->amount, 0, ',', '.') }}
                                </td>
                                <td class="px-6 py-4 text-right text-gray-700">
                                    Rp {{ number_format((float) $trx->balance_after, 0, ',', '.') }}
                                </td>
                                <td class="px-6 py-4 text-gray-600">{{ $trx->recorder?->name }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-6 py-10 text-center text-gray-500">
                                    Belum ada transaksi. Klik "Setor / Tarik" untuk memulai.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $transactions->links() }}
        </div>
    </div>
</x-app-layout>