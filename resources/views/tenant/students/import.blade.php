<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="text-xl font-semibold text-gray-800">Impor Siswa dari Excel</h2>
            <a href="{{ route('tenant.students.index') }}" class="text-sm text-gray-600 hover:underline">Kembali</a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-2xl space-y-4 px-4 sm:px-6 lg:px-8">
            <div class="rounded-xl bg-white p-6 shadow-sm">
                <h3 class="text-sm font-semibold text-gray-800">Format file Excel</h3>
                <p class="mt-1 text-sm text-gray-600">
                    Baris pertama harus berisi header. Kolom wajib: <span class="font-mono">nis</span>,
                    <span class="font-mono">full_name</span>, <span class="font-mono">class_name</span>.
                    Kolom opsional: <span class="font-mono">academic_year</span>,
                    <span class="font-mono">nisn</span>, <span class="font-mono">phone</span>,
                    <span class="font-mono">parent_name</span>, <span class="font-mono">parent_phone</span>,
                    <span class="font-mono">address</span>.
                </p>
                <div class="mt-3 overflow-x-auto rounded-lg bg-slate-50 p-3 text-xs text-slate-700">
                    <table class="min-w-full text-left">
                        <thead class="font-semibold text-slate-600">
                            <tr>
                                <th class="pr-4">nis</th><th class="pr-4">full_name</th><th class="pr-4">class_name</th>
                                <th class="pr-4">academic_year</th><th>nisn</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr><td class="pr-4">2026001</td><td class="pr-4">Ani Lestari</td><td class="pr-4">X PPLG 1</td><td class="pr-4">2026/2027</td><td>0091234567</td></tr>
                            <tr><td class="pr-4">2026002</td><td class="pr-4">Budi Santoso</td><td class="pr-4">X PPLG 1</td><td class="pr-4">2026/2027</td><td></td></tr>
                        </tbody>
                    </table>
                </div>
                <p class="mt-3 text-sm text-gray-500">
                    NIS harus unik per sekolah. Jika ada satu baris yang gagal divalidasi,
                    seluruh impor dibatalkan (tidak ada siswa yang tersimpan). Kelas akan dibuat
                    otomatis bila belum ada.
                </p>
                <a href="{{ route('tenant.students.import-template') }}"
                   class="mt-3 inline-block text-sm font-semibold text-emerald-700 hover:underline">
                    Unduh template Excel
                </a>
            </div>

            <div class="rounded-xl bg-white p-6 shadow-sm">
                <form method="POST" action="{{ route('tenant.students.import') }}" enctype="multipart/form-data" class="space-y-4">
                    @csrf
                    <div>
                        <x-input-label for="file" value="File Excel (.xlsx / .xls)" />
                        <input id="file" name="file" type="file" accept=".xlsx,.xls,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,application/vnd.ms-excel"
                               class="mt-1 block w-full rounded-md border-gray-300 text-sm" required />
                        <x-input-error :messages="$errors->get('file')" class="mt-2" />
                        @foreach ($errors->getMessages() as $key => $messages)
                            @if (str_starts_with($key, 'baris_'))
                                <x-input-error :messages="$messages" class="mt-2" />
                            @endif
                        @endforeach
                    </div>
                    <div class="flex items-center justify-end gap-3">
                        <a href="{{ route('tenant.students.index') }}" class="text-sm text-gray-600 hover:underline">Batal</a>
                        <x-primary-button>Impor</x-primary-button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
