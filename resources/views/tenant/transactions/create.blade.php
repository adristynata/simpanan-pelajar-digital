<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold text-gray-800">Setor / Tarik Tabungan</h2>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-2xl px-4 sm:px-6 lg:px-8">
            <div class="rounded-xl bg-white p-6 shadow-sm">
                <form method="POST" action="{{ route('tenant.transactions.store') }}" class="space-y-5">
                    @csrf
                    <input type="hidden" name="idempotency_key" value="{{ old('idempotency_key', (string) \Illuminate\Support\Str::uuid()) }}">

                    <div>
                        <x-input-label value="Siswa" />
                        <div
                            class="mt-1"
                            data-vue-component="StudentPicker"
                            data-vue-props="{{ json_encode([
                                'students' => $students->map(fn ($s) => [
                                    'id' => $s->id,
                                    'nis' => $s->nis,
                                    'full_name' => $s->full_name,
                                    'balance' => (float) ($s->savingsAccount?->balance ?? 0),
                                ])->values(),
                                'name' => 'student_id',
                                'oldValue' => old('student_id') ? (int) old('student_id') : null,
                            ]) }}"
                        ></div>
                        <x-input-error :messages="$errors->get('student_id')" class="mt-2" />
                    </div>

                    <div>
                        <x-input-label value="Jenis Transaksi" />
                        <div class="mt-2 flex gap-6 text-sm text-gray-700">
                            <label class="flex items-center gap-2">
                                <input type="radio" name="type" value="deposit"
                                       class="text-emerald-600" @checked(old('type', 'deposit') === 'deposit')>
                                Setoran
                            </label>
                            <label class="flex items-center gap-2">
                                <input type="radio" name="type" value="withdrawal"
                                       class="text-emerald-600" @checked(old('type') === 'withdrawal')>
                                Penarikan
                            </label>
                        </div>
                        <x-input-error :messages="$errors->get('type')" class="mt-2" />
                    </div>

                    <div>
                        <x-input-label for="amount" value="Nominal (Rp)" />
                        <x-text-input id="amount" name="amount" type="number" step="0.01" min="0.01"
                                      class="mt-1 block w-full" :value="old('amount')" required />
                        <x-input-error :messages="$errors->get('amount')" class="mt-2" />
                    </div>

                    <div>
                        <x-input-label for="notes" value="Catatan (opsional)" />
                        <x-text-input id="notes" name="notes" type="text" class="mt-1 block w-full"
                                      :value="old('notes')" />
                        <x-input-error :messages="$errors->get('notes')" class="mt-2" />
                    </div>

                    <div class="flex items-center justify-end gap-3">
                        <a href="{{ route('tenant.transactions.index') }}" class="text-sm text-gray-600 hover:underline">Batal</a>
                        <x-primary-button>Simpan Transaksi</x-primary-button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>