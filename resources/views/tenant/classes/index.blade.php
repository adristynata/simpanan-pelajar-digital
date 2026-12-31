<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="text-xl font-semibold text-gray-800">Data Kelas</h2>
            <a href="{{ route('tenant.classes.create') }}"
               class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700">
                + Tambah Kelas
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

            <form method="GET" class="flex flex-wrap items-center gap-3 rounded-xl bg-white p-4 shadow-sm">
                <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari nama kelas..."
                       class="w-full rounded-lg border-gray-300 text-sm sm:w-64" />
                <button type="submit" class="rounded-lg bg-slate-800 px-4 py-2 text-sm font-semibold text-white">Cari</button>
            </form>

            <div class="overflow-x-auto rounded-xl bg-white shadow-sm">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-left text-xs font-semibold uppercase text-gray-500">
                        <tr>
                            <th class="px-6 py-3 whitespace-nowrap">Nama Kelas</th>
                            <th class="px-6 py-3 whitespace-nowrap">Tingkat</th>
                            <th class="px-6 py-3 whitespace-nowrap">Tahun Ajaran</th>
                            <th class="px-6 py-3 whitespace-nowrap">Jumlah Siswa</th>
                            <th class="px-6 py-3 text-right whitespace-nowrap">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($classes as $class)
                            <tr>
                                <td class="px-6 py-4 font-medium text-gray-900">{{ $class->name }}</td>
                                <td class="px-6 py-4 text-gray-600">{{ $class->grade_level ?: '-' }}</td>
                                <td class="px-6 py-4 text-gray-600">{{ $class->academic_year }}</td>
                                <td class="px-6 py-4 text-gray-600">{{ $class->students_count }}</td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="flex justify-end items-center gap-3 whitespace-nowrap">
                                        <a href="{{ route('tenant.students.index', ['school_class_id' => $class->id]) }}"
                                           class="text-slate-600 hover:underline">Lihat Siswa</a>
                                        <a href="{{ route('tenant.classes.edit', $class) }}"
                                           class="text-emerald-700 hover:underline">Ubah</a>
                                        <form method="POST" action="{{ route('tenant.classes.destroy', $class) }}"
                                              onsubmit="return confirm('Hapus kelas {{ $class->name }}?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-red-700 hover:underline">Hapus</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-6 py-10 text-center text-gray-500">
                                    Belum ada kelas. Klik "Tambah Kelas" untuk memulai.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $classes->links() }}
        </div>
    </div>
</x-app-layout>
