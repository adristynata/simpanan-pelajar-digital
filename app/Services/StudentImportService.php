<?php

namespace App\Services;

use App\Models\SchoolClass;
use App\Models\Student;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StudentImportService
{
    /** Kolom wajib di header CSV. */
    private const REQUIRED_HEADERS = ['nis', 'full_name', 'class_name'];

    /** Kolom opsional yang dikenali. */
    private const OPTIONAL_HEADERS = ['academic_year', 'nisn', 'phone', 'parent_name', 'parent_phone', 'address'];

    public function __construct(
        private readonly StudentService $students,
        private readonly AuditService $audit,
    ) {}

    /**
     * Impor massal siswa dari CSV. Semua baris divalidasi lebih dulu; bila ada satu saja
     * yang gagal, tidak ada siswa yang dibuat (rollback atomik).
     *
     * @return array{imported: int, credentials: array<int, array{name: string, nis: string, password: string}>}
     */
    public function import(UploadedFile $file): array
    {
        [$headers, $rows] = $this->parse($file);

        $errors = [];
        $normalized = [];
        $seenNis = [];

        foreach ($rows as $row) {
            $line = $row['_line'];
            $row = $row['data'];

            $nis = trim((string) ($row['nis'] ?? ''));
            $fullName = trim((string) ($row['full_name'] ?? ''));
            $className = trim((string) ($row['class_name'] ?? ''));
            $academicYear = trim((string) ($row['academic_year'] ?? '')) ?: '2026/2027';
            $nisn = trim((string) ($row['nisn'] ?? ''));

            $rowErrors = [];

            if ($nis === '') {
                $rowErrors[] = 'NIS wajib diisi.';
            } elseif (! preg_match('/^[A-Za-z0-9]+$/', $nis)) {
                $rowErrors[] = 'NIS hanya boleh berisi huruf dan angka.';
            } elseif (strlen($nis) > 32) {
                $rowErrors[] = 'NIS maksimal 32 karakter.';
            } elseif (isset($seenNis[$nis])) {
                $rowErrors[] = 'NIS duplikat di dalam file (sudah ada di baris '.$seenNis[$nis].').';
            } elseif (Student::query()->where('nis', $nis)->exists()) {
                $rowErrors[] = 'NIS sudah terdaftar di sekolah ini.';
            }

            if ($fullName === '') {
                $rowErrors[] = 'Nama lengkap wajib diisi.';
            } elseif (mb_strlen($fullName) > 150) {
                $rowErrors[] = 'Nama lengkap maksimal 150 karakter.';
            }

            if ($className === '') {
                $rowErrors[] = 'Nama kelas wajib diisi.';
            } elseif (mb_strlen($className) > 80) {
                $rowErrors[] = 'Nama kelas maksimal 80 karakter.';
            }

            if (mb_strlen($academicYear) > 20) {
                $rowErrors[] = 'Tahun ajaran maksimal 20 karakter.';
            }

            if ($nisn !== '' && ! preg_match('/^\d{10}$/', $nisn)) {
                $rowErrors[] = 'NISN harus 10 digit angka.';
            }

            if ($rowErrors !== []) {
                $errors["baris_{$line}"] = 'Baris '.$line.': '.implode(' ', $rowErrors);

                continue;
            }

            $seenNis[$nis] = $line;

            $normalized[] = [
                'nis' => $nis,
                'full_name' => $fullName,
                'class_name' => $className,
                'academic_year' => $academicYear,
                'nisn' => $nisn !== '' ? $nisn : null,
                'phone' => $this->nullable($row['phone'] ?? null),
                'parent_name' => $this->nullable($row['parent_name'] ?? null),
                'parent_phone' => $this->nullable($row['parent_phone'] ?? null),
                'address' => $this->nullable($row['address'] ?? null),
            ];
        }

        if ($normalized === [] && $errors === []) {
            $errors['file'] = 'File CSV tidak berisi baris data.';
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        return DB::transaction(function () use ($normalized) {
            $credentials = [];

            foreach ($normalized as $row) {
                $class = SchoolClass::query()->firstOrCreate([
                    'name' => $row['class_name'],
                    'academic_year' => $row['academic_year'],
                ]);

                [$student, $password] = $this->students->create([
                    'school_class_id' => $class->id,
                    'nis' => $row['nis'],
                    'full_name' => $row['full_name'],
                    'nisn' => $row['nisn'],
                    'phone' => $row['phone'],
                    'parent_name' => $row['parent_name'],
                    'parent_phone' => $row['parent_phone'],
                    'address' => $row['address'],
                ]);

                $credentials[] = [
                    'name' => $student->full_name,
                    'nis' => $student->nis,
                    'password' => $password,
                ];
            }

            $this->audit->log(
                'student.imported',
                null,
                newValues: ['count' => count($credentials)],
                tenantId: (int) auth()->user()->tenant_id,
                metadata: ['source' => 'csv'],
            );

            return [
                'imported' => count($credentials),
                'credentials' => $credentials,
            ];
        });
    }

    /**
     * @return array{0: array<int, string>, 1: array<int, array{_line: int, data: array<string, string|null>}>}
     */
    private function parse(UploadedFile $file): array
    {
        $handle = fopen($file->getRealPath(), 'r');

        if ($handle === false) {
            throw ValidationException::withMessages(['file' => 'File CSV tidak bisa dibaca.']);
        }

        $headerRow = fgetcsv($handle);

        if ($headerRow === false || $headerRow === [null]) {
            fclose($handle);

            throw ValidationException::withMessages(['file' => 'File CSV kosong atau tidak memiliki header.']);
        }

        $headers = array_map(
            fn ($h) => strtolower(trim((string) preg_replace('/^\xEF\xBB\xBF/', '', (string) $h))),
            $headerRow,
        );

        $missing = array_diff(self::REQUIRED_HEADERS, $headers);

        if ($missing !== []) {
            fclose($handle);

            throw ValidationException::withMessages([
                'file' => 'Header CSV tidak lengkap. Kolom wajib: '.implode(', ', self::REQUIRED_HEADERS).'.',
            ]);
        }

        $allowed = array_merge(self::REQUIRED_HEADERS, self::OPTIONAL_HEADERS);
        $rows = [];
        $line = 1;

        while (($data = fgetcsv($handle)) !== false) {
            $line++;

            if ($data === [null] || count(array_filter($data, fn ($v) => trim((string) $v) !== '')) === 0) {
                continue; // lewati baris kosong
            }

            if (count($data) !== count($headers)) {
                fclose($handle);

                throw ValidationException::withMessages([
                    "baris_{$line}" => "Baris {$line}: jumlah kolom (".count($data).') tidak sama dengan header ('.count($headers).').',
                ]);
            }

            $row = [];
            foreach ($headers as $i => $header) {
                if (in_array($header, $allowed, true)) {
                    $row[$header] = trim((string) ($data[$i] ?? ''));
                }
            }

            $rows[] = ['_line' => $line, 'data' => $row];
        }

        fclose($handle);

        return [$headers, $rows];
    }

    private function nullable(?string $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}
