<?php

namespace App\Services;

use App\Models\SchoolClass;
use App\Models\Student;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class StudentImportService
{
    /** Kolom wajib di header Excel. */
    private const REQUIRED_HEADERS = ['nis', 'full_name', 'class_name'];

    /** Kolom opsional yang dikenali. */
    private const OPTIONAL_HEADERS = ['academic_year', 'nisn', 'phone', 'parent_name', 'parent_phone', 'address'];

    public function __construct(
        private readonly StudentService $students,
        private readonly AuditService $audit,
    ) {}

    /**
     * Impor massal siswa dari file Excel (.xlsx/.xls). Semua baris divalidasi lebih dulu;
     * bila ada satu saja yang gagal, tidak ada siswa yang dibuat (rollback atomik).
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
            $errors['file'] = 'File Excel tidak berisi baris data.';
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
                metadata: ['source' => 'excel'],
            );

            return [
                'imported' => count($credentials),
                'credentials' => $credentials,
            ];
        });
    }

    /**
     * Template Excel siap isi dengan header dan dua baris contoh.
     */
    public function template(): string
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Siswa');

        $headers = array_merge(self::REQUIRED_HEADERS, self::OPTIONAL_HEADERS);
        $rows = [
            $headers,
            ['2026001', 'Ani Lestari', 'X PPLG 1', '2026/2027', '0091234567', '081234567890', 'Budi', '081298765432', 'Jl. Mawar 1'],
            ['2026002', 'Budi Santoso', 'X PPLG 1', '2026/2027', '', '', '', '', ''],
        ];

        foreach ($rows as $rowIndex => $row) {
            foreach ($row as $columnIndex => $value) {
                $coordinate = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($columnIndex + 1).($rowIndex + 1);
                // Simpan sebagai teks eksplisit agar nol di depan NIS/NISN tidak hilang.
                $sheet->setCellValueExplicit(
                    $coordinate,
                    $value,
                    \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING,
                );
            }
        }

        foreach (range('A', 'I') as $column) {
            $sheet->getColumnDimension($column)->setWidth(18);
        }
        $sheet->getStyle('A2:A1000')->getNumberFormat()->setFormatCode('@');
        $sheet->getStyle('E2:E1000')->getNumberFormat()->setFormatCode('@');

        $base = tempnam(sys_get_temp_dir(), 'template');
        $path = $base.'.xlsx';
        (new Xlsx($spreadsheet))->save($path);
        $spreadsheet->disconnectWorksheets();
        @unlink($base);

        return $path;
    }

    /**
     * @return array{0: array<int, string>, 1: array<int, array{_line: int, data: array<string, string|null>}>}
     */
    private function parse(UploadedFile $file): array
    {
        try {
            $reader = IOFactory::createReaderForFile($file->getRealPath());
            $reader->setReadDataOnly(true);
            $spreadsheet = $reader->load($file->getRealPath());
        } catch (\Throwable) {
            throw ValidationException::withMessages(['file' => 'File Excel tidak bisa dibaca. Pastikan formatnya .xlsx atau .xls.']);
        }

        $rawRows = $spreadsheet->getActiveSheet()->toArray(null, true, false, false);
        $spreadsheet->disconnectWorksheets();

        $headerRow = null;

        foreach ($rawRows as $index => $data) {
            if ($this->rowIsBlank($data)) {
                continue;
            }

            $headerRow = ['_index' => $index, 'data' => $data];

            break;
        }

        if ($headerRow === null) {
            throw ValidationException::withMessages(['file' => 'File Excel kosong atau tidak memiliki header.']);
        }

        $headers = array_map(
            fn ($h) => strtolower(trim((string) $h)),
            array_map(fn ($v) => $this->cellToString($v), $headerRow['data']),
        );

        // Buang sel header kosong di ujung kanan (sel kosong yang ikut terbaca dari sheet).
        while ($headers !== [] && end($headers) === '') {
            array_pop($headers);
        }

        $missing = array_diff(self::REQUIRED_HEADERS, $headers);

        if ($missing !== []) {
            throw ValidationException::withMessages([
                'file' => 'Header Excel tidak lengkap. Kolom wajib: '.implode(', ', self::REQUIRED_HEADERS).'.',
            ]);
        }

        $allowed = array_merge(self::REQUIRED_HEADERS, self::OPTIONAL_HEADERS);
        $rows = [];

        foreach ($rawRows as $index => $data) {
            if ($index <= $headerRow['_index'] || $this->rowIsBlank($data)) {
                continue;
            }

            $line = $index + 1;

            if (count($data) !== count($headers)) {
                throw ValidationException::withMessages([
                    "baris_{$line}" => "Baris {$line}: jumlah kolom (".count($data).') tidak sama dengan header ('.count($headers).').',
                ]);
            }

            $row = [];
            foreach ($headers as $i => $header) {
                if (in_array($header, $allowed, true)) {
                    $row[$header] = trim($this->cellToString($data[$i] ?? null));
                }
            }

            $rows[] = ['_line' => $line, 'data' => $row];
        }

        return [$headers, $rows];
    }

    private function rowIsBlank(array $data): bool
    {
        foreach ($data as $value) {
            if (trim($this->cellToString($value)) !== '') {
                return false;
            }
        }

        return true;
    }

    private function cellToString(mixed $value): string
    {
        if ($value === null) {
            return '';
        }

        if (is_float($value) && floor($value) === $value) {
            return sprintf('%.0f', $value);
        }

        if (is_bool($value)) {
            return $value ? '1' : '0';
        }

        return (string) $value;
    }

    private function nullable(?string $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}
