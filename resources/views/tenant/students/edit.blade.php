<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold text-gray-800">Ubah Data Siswa</h2>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-2xl px-4 sm:px-6 lg:px-8">
            <div class="rounded-xl bg-white p-6 shadow-sm">
                <form method="POST" action="{{ route('tenant.students.update', $student) }}" class="space-y-5">
                    @csrf
                    @method('PUT')

                    <div>
                        <x-input-label for="nis" value="NIS (username login, tidak bisa diubah)" />
                        <x-text-input id="nis" type="text" class="mt-1 block w-full bg-gray-100"
                                      :value="$student->nis" disabled />
                    </div>

                    <div class="grid gap-5 sm:grid-cols-2">
                        <div>
                            <x-input-label for="class_name" value="Kelas" />
                            <x-text-input id="class_name" name="class_name" type="text" class="mt-1 block w-full"
                                          :value="old('class_name', $student->schoolClass?->name)" placeholder="Contoh: X PPLG 2" required />
                            <x-input-error :messages="$errors->get('class_name')" class="mt-2" />
                        </div>
                        <div>
                            <x-input-label for="academic_year" value="Tahun Ajaran" />
                            <x-text-input id="academic_year" name="academic_year" type="text" class="mt-1 block w-full"
                                          :value="old('academic_year', $student->schoolClass?->academic_year)" placeholder="2026/2027" required />
                            <x-input-error :messages="$errors->get('academic_year')" class="mt-2" />
                        </div>
                    </div>
                    <p class="text-sm text-gray-500">Kelas akan otomatis dibuat jika belum ada.</p>

                    <div>
                        <x-input-label for="full_name" value="Nama Lengkap" />
                        <x-text-input id="full_name" name="full_name" type="text" class="mt-1 block w-full"
                                      :value="old('full_name', $student->full_name)" required />
                        <x-input-error :messages="$errors->get('full_name')" class="mt-2" />
                    </div>

                    <div>
                        <x-input-label for="nisn" value="NISN (opsional, 10 digit)" />
                        <x-text-input id="nisn" name="nisn" type="text" class="mt-1 block w-full"
                                      :value="old('nisn', $student->nisn)" />
                        <x-input-error :messages="$errors->get('nisn')" class="mt-2" />
                    </div>

                    <div class="grid gap-5 sm:grid-cols-2">
                        <div>
                            <x-input-label for="phone" value="No. HP Siswa (opsional)" />
                            <x-text-input id="phone" name="phone" type="text" class="mt-1 block w-full"
                                          :value="old('phone', $student->phone)" />
                            <x-input-error :messages="$errors->get('phone')" class="mt-2" />
                        </div>
                        <div>
                            <x-input-label for="parent_phone" value="No. HP Wali (opsional)" />
                            <x-text-input id="parent_phone" name="parent_phone" type="text" class="mt-1 block w-full"
                                          :value="old('parent_phone', $student->parent_phone)" />
                            <x-input-error :messages="$errors->get('parent_phone')" class="mt-2" />
                        </div>
                    </div>

                    <div>
                        <x-input-label for="parent_name" value="Nama Wali (opsional)" />
                        <x-text-input id="parent_name" name="parent_name" type="text" class="mt-1 block w-full"
                                      :value="old('parent_name', $student->parent_name)" />
                        <x-input-error :messages="$errors->get('parent_name')" class="mt-2" />
                    </div>

                    <div>
                        <x-input-label for="address" value="Alamat (opsional)" />
                        <textarea id="address" name="address" rows="3"
                                  class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">{{ old('address', $student->address) }}</textarea>
                        <x-input-error :messages="$errors->get('address')" class="mt-2" />
                    </div>

                    <label class="flex items-center gap-2 text-sm text-gray-700">
                        <input type="checkbox" name="is_active" value="1"
                               class="rounded border-gray-300 text-emerald-600"
                               @checked(old('is_active', $student->is_active))>
                        Siswa aktif (siswa nonaktif tidak bisa login)
                    </label>

                    <div class="flex items-center justify-end gap-3">
                        <a href="{{ route('tenant.students.index') }}" class="text-sm text-gray-600 hover:underline">Batal</a>
                        <x-primary-button>Simpan Perubahan</x-primary-button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>