<?php

use App\Models\AuditLog;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Tenant;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

beforeEach(function () {
    TenantContext::clear();
    $this->app['auth']->forgetGuards();
});

afterEach(function () {
    TenantContext::clear();
});

function makeImportExcel(array $rows, string $name = 'siswa.xlsx'): UploadedFile
{
    $spreadsheet = new Spreadsheet;
    $spreadsheet->getActiveSheet()->fromArray($rows, null, 'A1');

    $path = tempnam(sys_get_temp_dir(), 'xlsx').'.xlsx';
    (new Xlsx($spreadsheet))->save($path);
    $spreadsheet->disconnectWorksheets();

    return new UploadedFile(
        $path,
        $name,
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        null,
        true,
    );
}

function excelRowsFromUpload(UploadedFile $file): array
{
    $spreadsheet = IOFactory::load($file->getRealPath());
    $rows = $spreadsheet->getActiveSheet()->toArray(null, true, false, false);
    $spreadsheet->disconnectWorksheets();

    return $rows;
}

test('admin tenant dapat mengimpor siswa dari Excel dan kelas dibuat otomatis', function () {
    $tenant = Tenant::factory()->create();
    $admin = User::factory()->adminTenant($tenant)->create();

    $file = makeImportExcel([
        ['nis', 'full_name', 'class_name', 'academic_year', 'nisn'],
        ['50001', 'Ani Lestari', 'X PPLG 1', '2026/2027', '0091234567'],
        ['50002', 'Budi Santoso', 'X PPLG 1', '2026/2027', ''],
    ]);

    $this->actingAs($admin)
        ->post(route('tenant.students.import'), ['file' => $file])
        ->assertRedirect(route('tenant.students.index'))
        ->assertSessionHas('status', '2 siswa berhasil diimpor dari Excel.');

    expect(session('imported_credentials'))->toHaveCount(2)
        ->and(session('imported_credentials')[0]['nis'])->toBe('50001');

    $classes = TenantContext::runFor($tenant->id, fn () => SchoolClass::query()->where('name', 'X PPLG 1')->get());
    $students = TenantContext::runFor($tenant->id, fn () => Student::query()->orderBy('nis')->get());

    expect($classes)->toHaveCount(1)
        ->and($students)->toHaveCount(2)
        ->and($students[0]->school_class_id)->toBe($classes[0]->id)
        ->and($students[0]->user->username)->toBe('50001')
        ->and(TenantContext::runFor($tenant->id, fn () => AuditLog::query()->where('event', 'student.imported')->exists()))->toBeTrue();
});

test('kredensial hasil impor ditampilkan sekali di halaman daftar siswa', function () {
    $tenant = Tenant::factory()->create();
    $admin = User::factory()->adminTenant($tenant)->create();

    $this->actingAs($admin)
        ->withSession(['imported_credentials' => [
            ['name' => 'Ani Lestari', 'nis' => '50001', 'password' => 'secret123'],
        ]])
        ->get(route('tenant.students.index'))
        ->assertOk()
        ->assertSee('Kredensial login siswa hasil impor')
        ->assertSee('50001')
        ->assertSee('secret123');
});

test('satu baris gagal membuat seluruh impor dibatalkan', function () {
    $tenant = Tenant::factory()->create();
    $admin = User::factory()->adminTenant($tenant)->create();

    $file = makeImportExcel([
        ['nis', 'full_name', 'class_name'],
        ['50001', 'Ani Lestari', 'X PPLG 1'],
        ['', 'Budi Santoso', 'X PPLG 1'],
    ]);

    $this->actingAs($admin)
        ->post(route('tenant.students.import'), ['file' => $file])
        ->assertSessionHasErrors('baris_3');

    expect(TenantContext::runFor($tenant->id, fn () => Student::query()->count()))->toBe(0)
        ->and(TenantContext::runFor($tenant->id, fn () => SchoolClass::query()->count()))->toBe(0);
});

test('NIS duplikat di dalam file ditolak', function () {
    $tenant = Tenant::factory()->create();
    $admin = User::factory()->adminTenant($tenant)->create();

    $file = makeImportExcel([
        ['nis', 'full_name', 'class_name'],
        ['50001', 'Ani Lestari', 'X PPLG 1'],
        ['50001', 'Budi Santoso', 'X PPLG 1'],
    ]);

    $this->actingAs($admin)
        ->post(route('tenant.students.import'), ['file' => $file])
        ->assertSessionHasErrors('baris_3');

    expect(TenantContext::runFor($tenant->id, fn () => Student::query()->count()))->toBe(0);
});

test('NIS yang sudah terdaftar di sekolah ditolak saat impor', function () {
    $tenant = Tenant::factory()->create();
    $admin = User::factory()->adminTenant($tenant)->create();

    $this->actingAs($admin)->post(route('tenant.students.import'), [
        'file' => makeImportExcel([
            ['nis', 'full_name', 'class_name'],
            ['50001', 'Ani Lestari', 'X PPLG 1'],
        ]),
    ])->assertSessionHasNoErrors();

    $this->actingAs($admin)->post(route('tenant.students.import'), [
        'file' => makeImportExcel([
            ['nis', 'full_name', 'class_name'],
            ['50001', 'Ani Lagi', 'X PPLG 1'],
        ]),
    ])->assertSessionHasErrors('baris_2');

    expect(TenantContext::runFor($tenant->id, fn () => Student::query()->count()))->toBe(1);
});

test('header Excel wajib lengkap dan jumlah kolom harus sama', function () {
    $tenant = Tenant::factory()->create();
    $admin = User::factory()->adminTenant($tenant)->create();

    $this->actingAs($admin)->post(route('tenant.students.import'), [
        'file' => makeImportExcel([
            ['nis', 'full_name'],
            ['50001', 'Ani Lestari'],
        ]),
    ])->assertSessionHasErrors('file');

    $this->actingAs($admin)->post(route('tenant.students.import'), [
        'file' => makeImportExcel([
            ['nis', 'full_name', 'class_name', ''],
            ['50001', 'Ani Lestari', 'X PPLG 1', 'kelebihan'],
        ]),
    ])->assertSessionHasErrors('baris_2');
});

test('file kosong atau tanpa baris data ditolak', function () {
    $tenant = Tenant::factory()->create();
    $admin = User::factory()->adminTenant($tenant)->create();

    $this->actingAs($admin)->post(route('tenant.students.import'), [
        'file' => makeImportExcel([['nis', 'full_name', 'class_name']]),
    ])->assertSessionHasErrors('file');

    $this->actingAs($admin)->post(route('tenant.students.import'), [
        'file' => makeImportExcel([['']]),
    ])->assertSessionHasErrors('file');
});

test('file selain Excel ditolak', function () {
    $tenant = Tenant::factory()->create();
    $admin = User::factory()->adminTenant($tenant)->create();

    $path = tempnam(sys_get_temp_dir(), 'csv');
    file_put_contents($path, "nis,full_name,class_name\n50001,Ani Lestari,X PPLG 1\n");
    $csv = new UploadedFile($path, 'siswa.csv', 'text/csv', null, true);

    $this->actingAs($admin)
        ->post(route('tenant.students.import'), ['file' => $csv])
        ->assertSessionHasErrors('file');

    expect(TenantContext::runFor($tenant->id, fn () => Student::query()->count()))->toBe(0);
});

test('baris kosong di tengah file dilewati tanpa menggeser nomor baris error', function () {
    $tenant = Tenant::factory()->create();
    $admin = User::factory()->adminTenant($tenant)->create();

    $file = makeImportExcel([
        ['nis', 'full_name', 'class_name'],
        ['50001', 'Ani Lestari', 'X PPLG 1'],
        ['', '', ''],
        ['', 'Budi Santoso', 'X PPLG 1'],
    ]);

    $this->actingAs($admin)
        ->post(route('tenant.students.import'), ['file' => $file])
        ->assertSessionHasErrors('baris_4');

    expect(TenantContext::runFor($tenant->id, fn () => Student::query()->count()))->toBe(0);
});

test('kolom opsional terisi tersimpan dan NISN tidak valid ditolak', function () {
    $tenant = Tenant::factory()->create();
    $admin = User::factory()->adminTenant($tenant)->create();

    $this->actingAs($admin)->post(route('tenant.students.import'), [
        'file' => makeImportExcel([
            ['nis', 'full_name', 'class_name', 'nisn', 'phone', 'parent_name', 'parent_phone', 'address'],
            ['50001', 'Ani Lestari', 'X PPLG 1', '123', '0812', 'Budi', '0813', 'Jl. Mawar 1'],
        ]),
    ])->assertSessionHasErrors('baris_2');

    $this->actingAs($admin)->post(route('tenant.students.import'), [
        'file' => makeImportExcel([
            ['nis', 'full_name', 'class_name', 'nisn', 'phone', 'parent_name', 'parent_phone', 'address'],
            ['50001', 'Ani Lestari', 'X PPLG 1', '0091234567', '0812', 'Budi', '0813', 'Jl. Mawar 1'],
        ]),
    ])->assertSessionHasNoErrors();

    $student = TenantContext::runFor($tenant->id, fn () => Student::query()->where('nis', '50001')->first());
    expect($student->nisn)->toBe('0091234567')
        ->and($student->phone)->toBe('0812')
        ->and($student->parent_name)->toBe('Budi')
        ->and($student->parent_phone)->toBe('0813')
        ->and($student->address)->toBe('Jl. Mawar 1');
});

test('NIS dan NISN yang tersimpan sebagai angka di Excel tetap dibaca sebagai teks', function () {
    $tenant = Tenant::factory()->create();
    $admin = User::factory()->adminTenant($tenant)->create();

    $this->actingAs($admin)->post(route('tenant.students.import'), [
        'file' => makeImportExcel([
            ['nis', 'full_name', 'class_name', 'nisn'],
            [50001, 'Ani Lestari', 'X PPLG 1', 9123456789],
        ]),
    ])->assertSessionHasNoErrors();

    $student = TenantContext::runFor($tenant->id, fn () => Student::query()->first());
    expect($student->nis)->toBe('50001')
        ->and($student->nisn)->toBe('9123456789')
        ->and($student->user->username)->toBe('50001');
});

test('NIS yang sama di tenant lain tidak menghalangi impor', function () {
    $tenantA = Tenant::factory()->create();
    $tenantB = Tenant::factory()->create();
    $adminA = User::factory()->adminTenant($tenantA)->create();
    $adminB = User::factory()->adminTenant($tenantB)->create();

    $this->actingAs($adminA)->post(route('tenant.students.import'), [
        'file' => makeImportExcel([
            ['nis', 'full_name', 'class_name'],
            ['50001', 'Ani Lestari', 'X PPLG 1'],
        ]),
    ])->assertSessionHasNoErrors();

    $this->actingAs($adminB)->post(route('tenant.students.import'), [
        'file' => makeImportExcel([
            ['nis', 'full_name', 'class_name'],
            ['50001', 'Ani Lestari', 'X PPLG 1'],
        ]),
    ])->assertSessionHasNoErrors();

    expect(TenantContext::runFor($tenantB->id, fn () => Student::query()->where('nis', '50001')->exists()))->toBeTrue();
});

test('admin dapat mengunduh template Excel yang langsung bisa diimpor', function () {
    $tenant = Tenant::factory()->create();
    $admin = User::factory()->adminTenant($tenant)->create();

    $response = $this->actingAs($admin)->get(route('tenant.students.import-template'));

    $response->assertOk()
        ->assertDownload('template-impor-siswa.xlsx');

    $file = $response->baseResponse->getFile();
    $spreadsheet = IOFactory::load($file->getPathname());
    $sheet = $spreadsheet->getActiveSheet();
    $rows = $sheet->toArray(null, true, false, false);
    $nisType = $sheet->getCell('A2')->getDataType();
    $nisnType = $sheet->getCell('E2')->getDataType();
    $spreadsheet->disconnectWorksheets();

    expect($rows[0])->toContain('nis', 'full_name', 'class_name')
        ->and($rows[0])->toHaveCount(9)
        ->and((string) $rows[1][0])->toBe('2026001')
        ->and((string) $rows[1][4])->toBe('0091234567')
        ->and($nisType)->toBe('s')
        ->and($nisnType)->toBe('s');
});

test('siswa tidak dapat mengakses halaman, template, dan proses impor', function () {
    $tenant = Tenant::factory()->create();
    $student = User::factory()->student($tenant)->create(['username' => '50099']);

    $this->actingAs($student)->get(route('tenant.students.import-form'))->assertForbidden();
    $this->actingAs($student)->get(route('tenant.students.import-template'))->assertForbidden();
    $this->actingAs($student)->post(route('tenant.students.import'), [
        'file' => makeImportExcel([
            ['nis', 'full_name', 'class_name'],
            ['50001', 'Ani Lestari', 'X PPLG 1'],
        ]),
    ])->assertForbidden();

    expect(TenantContext::runFor($tenant->id, fn () => Student::query()->count()))->toBe(0);
});
