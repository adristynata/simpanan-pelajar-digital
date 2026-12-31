<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="text-xl font-semibold text-gray-800">Data Siswa</h2>
            <div class="flex items-center gap-2">
                <a href="{{ route('tenant.students.import-form') }}"
                   class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                    Impor Excel
                </a>
                <a href="{{ route('tenant.students.create') }}"
                   class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700">
                    + Tambah Siswa
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl space-y-4 px-4 sm:px-6 lg:px-8">

            @if (session('status'))
                <div class="rounded-lg bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                    {{ session('status') }}
                </div>
            @endif

            @if (session('imported_credentials'))
                @php($imported = session('imported_credentials'))
                <div class="rounded-lg border border-amber-300 bg-amber-50 px-4 py-4 text-sm text-amber-900">
                    <p class="font-semibold">
                        Kredensial login siswa hasil impor ({{ count($imported) }} siswa, hanya tampil sekali, catat sekarang)
                    </p>
                    <div class="mt-2 overflow-x-auto">
                        <table class="min-w-full text-xs">
                            <thead>
                                <tr class="text-left">
                                    <th class="py-1 pr-4">Nama</th>
                                    <th class="py-1 pr-4">NIS (username)</th>
                                    <th class="py-1">Password</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($imported as $cred)
                                    <tr>
                                        <td class="py-0.5 pr-4">{{ $cred['name'] }}</td>
                                        <td class="py-0.5 pr-4 font-mono">{{ $cred['nis'] }}</td>
                                        <td class="py-0.5 font-mono">{{ $cred['password'] }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif

            @if (session('new_credentials'))
                @php($cred = session('new_credentials'))
                <div class="rounded-lg border border-amber-300 bg-amber-50 px-4 py-4 text-sm text-amber-900">
                    <p class="font-semibold">Kredensial login siswa (hanya tampil sekali, catat sekarang)</p>
                    <dl class="mt-2 grid grid-cols-[auto,1fr] gap-x-4 gap-y-1">
                        <dt>Nama</dt><dd class="font-medium">{{ $cred['name'] }}</dd>
                        <dt>NIS (username)</dt><dd class="font-mono font-medium">{{ $cred['nis'] }}</dd>
                        <dt>Password</dt><dd class="font-mono font-medium">{{ $cred['password'] }}</dd>
                    </dl>
                </div>
            @endif

            <form method="GET" class="flex flex-wrap items-center gap-3 rounded-xl bg-white p-4 shadow-sm">
                <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari NIS atau nama..."
                       class="w-full rounded-lg border-gray-300 text-sm sm:w-64" />
                <select name="school_class_id" class="rounded-lg border-gray-300 text-sm">
                    <option value="">Semua Kelas</option>
                    @foreach ($classes as $class)
                        <option value="{{ $class->id }}" @selected((int) request('school_class_id') === $class->id)>
                            {{ $class->name }}
                        </option>
                    @endforeach
                </select>
                <button type="submit" class="rounded-lg bg-slate-800 px-4 py-2 text-sm font-semibold text-white">Filter</button>
            </form>

            <div class="overflow-hidden rounded-xl bg-white shadow-sm">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-left text-xs font-semibold uppercase text-gray-500">
                        <tr>
                            <th class="px-6 py-3">NIS</th>
                            <th class="px-6 py-3">Nama</th>
                            <th class="px-6 py-3">Kelas</th>
                            <th class="px-6 py-3">Status</th>
                            <th class="px-6 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($students as $student)
                            <tr>
                                <td class="px-6 py-4 font-mono text-gray-700">{{ $student->nis }}</td>
                                <td class="px-6 py-4 font-medium text-gray-900">{{ $student->full_name }}</td>
                                <td class="px-6 py-4 text-gray-600">{{ $student->schoolClass?->name }}</td>
                                <td class="px-6 py-4">
                                    @if ($student->is_active)
                                        <span class="rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700">Aktif</span>
                                    @else
                                        <span class="rounded-full bg-gray-100 px-2.5 py-1 text-xs font-semibold text-gray-600">Nonaktif</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4">
                                    <div class="flex justify-end gap-3">
                                        <a href="{{ route('tenant.students.edit', $student) }}"
                                           class="text-emerald-700 hover:underline">Ubah</a>
                                        <form method="POST" action="{{ route('tenant.students.reset-credentials', $student) }}"
                                              onsubmit="return confirm('Reset password {{ $student->full_name }}? Sesi aplikasi siswa akan keluar.')">
                                            @csrf
                                            <button type="submit" class="text-amber-700 hover:underline">Reset Password</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-6 py-10 text-center text-gray-500">
                                    Belum ada siswa. Klik "Tambah Siswa" untuk memulai.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $students->links() }}
        </div>
    </div>
</x-app-layout>