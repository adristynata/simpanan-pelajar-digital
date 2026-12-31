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

            @if ($errors->any())
                <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="GET" action="{{ route('tenant.transactions.index') }}"
                  class="flex flex-wrap items-end gap-3 rounded-xl bg-white p-4 shadow-sm">
                <div>
                    <label for="from" class="block text-xs font-semibold uppercase text-gray-500">Dari</label>
                    <input id="from" type="date" name="from" value="{{ $filters['from'] ?? '' }}"
                           class="mt-1 rounded-lg border-gray-300 text-sm">
                </div>
                <div>
                    <label for="to" class="block text-xs font-semibold uppercase text-gray-500">Sampai</label>
                    <input id="to" type="date" name="to" value="{{ $filters['to'] ?? '' }}"
                           class="mt-1 rounded-lg border-gray-300 text-sm">
                </div>
                <div>
                    <label for="type" class="block text-xs font-semibold uppercase text-gray-500">Jenis</label>
                    <select id="type" name="type" class="mt-1 rounded-lg border-gray-300 text-sm">
                        <option value="">Semua Jenis</option>
                        @foreach (\App\Enums\TransactionType::cases() as $type)
                            <option value="{{ $type->value }}" @selected(($filters['type'] ?? '') === $type->value)>
                                {{ $type->label() }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="student_id" class="block text-xs font-semibold uppercase text-gray-500">Siswa</label>
                    <select id="student_id" name="student_id" class="mt-1 rounded-lg border-gray-300 text-sm">
                        <option value="">Semua Siswa</option>
                        @foreach ($students as $student)
                            <option value="{{ $student->id }}" @selected((string) ($filters['student_id'] ?? '') === (string) $student->id)>
                                {{ $student->nis }} - {{ $student->full_name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="rounded-lg bg-slate-800 px-4 py-2 text-sm font-semibold text-white">
                    Terapkan Filter
                </button>
                <a href="{{ route('tenant.transactions.export', array_filter($filters)) }}"
                   class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                    Unduh CSV
                </a>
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
                            <th class="px-6 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($transactions as $trx)
                            <tr>
                                <td class="px-6 py-4 text-gray-600">{{ $trx->transacted_at?->format('d/m/Y H:i') }}</td>
                                <td class="px-6 py-4 font-mono text-xs text-gray-700">
                                    {{ $trx->reference_number }}
                                    @if ($trx->reversalOf)
                                        <span class="mt-1 block font-sans text-xs text-gray-500">
                                            Koreksi dari {{ $trx->reversalOf->reference_number }}
                                        </span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-gray-900">
                                    {{ $trx->student?->full_name }}
                                    <span class="block text-xs text-gray-500">{{ $trx->student?->nis }}</span>
                                </td>
                                <td class="px-6 py-4">
                                    @if ($trx->isReversal())
                                        <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-700">Koreksi</span>
                                    @elseif ($trx->type === \App\Enums\TransactionType::Deposit)
                                        <span class="rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700">Setoran</span>
                                    @else
                                        <span class="rounded-full bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-700">Penarikan</span>
                                    @endif
                                    @if ($trx->reversedBy)
                                        <span class="mt-1 block text-xs font-semibold text-red-600">
                                            Dibatalkan ({{ $trx->reversedBy->reference_number }})
                                        </span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-right font-medium text-gray-900">
                                    Rp {{ number_format((float) $trx->amount, 0, ',', '.') }}
                                </td>
                                <td class="px-6 py-4 text-right text-gray-700">
                                    Rp {{ number_format((float) $trx->balance_after, 0, ',', '.') }}
                                </td>
                                <td class="px-6 py-4 text-gray-600">{{ $trx->recorder?->name }}</td>
                                <td class="px-6 py-4 text-right">
                                    @if (! $trx->isReversal() && ! $trx->reversedBy)
                                        <details class="text-left">
                                            <summary class="cursor-pointer text-xs font-semibold text-red-700 hover:underline">
                                                Batalkan
                                            </summary>
                                            <form method="POST" action="{{ route('tenant.transactions.reverse', $trx) }}"
                                                  class="mt-2 w-56 space-y-2"
                                                  onsubmit="return confirm('Batalkan transaksi {{ $trx->reference_number }}? Entri koreksi akan dibuat dan saldo dikembalikan.')">
                                                @csrf
                                                <input type="hidden" name="idempotency_key" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
                                                <input type="text" name="notes" placeholder="Alasan koreksi" required maxlength="255"
                                                       class="w-full rounded-md border-gray-300 text-xs">
                                                <button type="submit"
                                                        class="w-full rounded-md bg-red-600 px-2 py-1 text-xs font-semibold text-white hover:bg-red-700">
                                                    Konfirmasi Pembatalan
                                                </button>
                                            </form>
                                        </details>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-6 py-10 text-center text-gray-500">
                                    Belum ada transaksi yang cocok dengan filter.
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
