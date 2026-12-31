<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold text-gray-800">Tambah Kelas</h2>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-2xl px-4 sm:px-6 lg:px-8">
            <div class="rounded-xl bg-white p-6 shadow-sm">
                <form method="POST" action="{{ route('tenant.classes.store') }}" class="space-y-5">
                    @csrf

                    <div>
                        <x-input-label for="name" value="Nama Kelas" />
                        <x-text-input id="name" name="name" type="text" class="mt-1 block w-full"
                                      :value="old('name')" placeholder="Contoh: X PPLG 2" required />
                        <x-input-error :messages="$errors->get('name')" class="mt-2" />
                    </div>

                    <div class="grid gap-5 sm:grid-cols-2">
                        <div>
                            <x-input-label for="academic_year" value="Tahun Ajaran" />
                            <x-text-input id="academic_year" name="academic_year" type="text" class="mt-1 block w-full"
                                          :value="old('academic_year', '2026/2027')" placeholder="2026/2027" required />
                            <x-input-error :messages="$errors->get('academic_year')" class="mt-2" />
                        </div>
                        <div>
                            <x-input-label for="grade_level" value="Tingkat (opsional)" />
                            <x-text-input id="grade_level" name="grade_level" type="text" class="mt-1 block w-full"
                                          :value="old('grade_level')" placeholder="Contoh: X" />
                            <x-input-error :messages="$errors->get('grade_level')" class="mt-2" />
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-3">
                        <a href="{{ route('tenant.classes.index') }}" class="text-sm text-gray-600 hover:underline">Batal</a>
                        <x-primary-button>Simpan</x-primary-button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
