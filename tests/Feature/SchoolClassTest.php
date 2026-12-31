<?php

use App\Models\AuditLog;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Tenant;
use App\Models\User;
use App\Support\TenantContext;

beforeEach(function () {
    TenantContext::clear();
    $this->app['auth']->forgetGuards();
});

afterEach(function () {
    TenantContext::clear();
});

function makeClassWithStudent(Tenant $tenant, string $className = 'X PPLG 1'): SchoolClass
{
    $class = TenantContext::runFor($tenant->id, fn () => SchoolClass::query()->create([
        'name' => $className,
        'academic_year' => '2026/2027',
        'grade_level' => 'X',
    ]));

    $user = User::factory()->student($tenant)->create([
        'username' => '30001',
        'name' => 'Siswa Kelas',
        'password' => 'rahasia123',
    ]);

    TenantContext::runFor($tenant->id, function () use ($user, $class) {
        $student = new Student([
            'school_class_id' => $class->id,
            'nis' => '30001',
            'full_name' => 'Siswa Kelas',
            'is_active' => true,
        ]);
        $student->forceFill(['user_id' => $user->id])->save();
    });

    return $class;
}

test('admin tenant dapat melihat daftar kelas beserta jumlah siswa', function () {
    $tenant = Tenant::factory()->create();
    $admin = User::factory()->adminTenant($tenant)->create();
    makeClassWithStudent($tenant, 'X PPLG 1');

    $this->actingAs($admin)
        ->get(route('tenant.classes.index'))
        ->assertOk()
        ->assertSee('X PPLG 1')
        ->assertSee('2026/2027');
});

test('admin tenant dapat membuat kelas baru dan tercatat di audit', function () {
    $tenant = Tenant::factory()->create();
    $admin = User::factory()->adminTenant($tenant)->create();

    $this->actingAs($admin)
        ->post(route('tenant.classes.store'), [
            'name' => 'XI AKL 2',
            'academic_year' => '2026/2027',
            'grade_level' => 'XI',
        ])
        ->assertRedirect(route('tenant.classes.index'));

    $class = TenantContext::runFor($tenant->id, fn () => SchoolClass::query()->where('name', 'XI AKL 2')->first());

    expect($class)->not->toBeNull()
        ->and($class->tenant_id)->toBe($tenant->id)
        ->and($class->grade_level)->toBe('XI')
        ->and(TenantContext::runFor($tenant->id, fn () => AuditLog::query()->where('event', 'class.created')->where('auditable_id', $class->id)->exists()))->toBeTrue();
});

test('nama kelas ganda pada tahun ajaran sama ditolak, beda tahun ajaran diterima', function () {
    $tenant = Tenant::factory()->create();
    $admin = User::factory()->adminTenant($tenant)->create();

    $this->actingAs($admin)->post(route('tenant.classes.store'), [
        'name' => 'X PPLG 1',
        'academic_year' => '2026/2027',
    ])->assertRedirect(route('tenant.classes.index'));

    $this->actingAs($admin)->post(route('tenant.classes.store'), [
        'name' => 'X PPLG 1',
        'academic_year' => '2026/2027',
    ])->assertSessionHasErrors('name');

    $this->actingAs($admin)->post(route('tenant.classes.store'), [
        'name' => 'X PPLG 1',
        'academic_year' => '2027/2028',
    ])->assertSessionHasNoErrors();

    expect(TenantContext::runFor($tenant->id, fn () => SchoolClass::query()->where('name', 'X PPLG 1')->count()))->toBe(2);
});

test('kelas dengan nama sama di tenant lain tidak menghalangi pembuatan', function () {
    $tenantA = Tenant::factory()->create();
    $tenantB = Tenant::factory()->create();
    $adminB = User::factory()->adminTenant($tenantB)->create();

    TenantContext::runFor($tenantA->id, fn () => SchoolClass::query()->create([
        'name' => 'X PPLG 1',
        'academic_year' => '2026/2027',
    ]));

    $this->actingAs($adminB)->post(route('tenant.classes.store'), [
        'name' => 'X PPLG 1',
        'academic_year' => '2026/2027',
    ])->assertSessionHasNoErrors();

    expect(TenantContext::runFor($tenantB->id, fn () => SchoolClass::query()->count()))->toBe(1);
});

test('admin tenant dapat mengubah nama kelas dan tercatat di audit', function () {
    $tenant = Tenant::factory()->create();
    $admin = User::factory()->adminTenant($tenant)->create();
    $class = makeClassWithStudent($tenant, 'X PPLG 1');

    $this->actingAs($admin)
        ->put(route('tenant.classes.update', $class), [
            'name' => 'X PPLG 2',
            'academic_year' => '2026/2027',
            'grade_level' => 'X',
        ])
        ->assertRedirect(route('tenant.classes.index'));

    $fresh = TenantContext::runFor($tenant->id, fn () => SchoolClass::query()->find($class->id));

    expect($fresh->name)->toBe('X PPLG 2')
        ->and(TenantContext::runFor($tenant->id, fn () => AuditLog::query()->where('event', 'class.updated')->where('auditable_id', $class->id)->exists()))->toBeTrue();
});

test('kelas yang masih memiliki siswa tidak dapat dihapus', function () {
    $tenant = Tenant::factory()->create();
    $admin = User::factory()->adminTenant($tenant)->create();
    $class = makeClassWithStudent($tenant, 'X PPLG 1');

    $this->actingAs($admin)
        ->delete(route('tenant.classes.destroy', $class))
        ->assertRedirect(route('tenant.classes.index'))
        ->assertSessionHasErrors('class');

    expect(TenantContext::runFor($tenant->id, fn () => SchoolClass::query()->whereKey($class->id)->exists()))->toBeTrue();
});

test('kelas kosong dapat dihapus dan tercatat di audit', function () {
    $tenant = Tenant::factory()->create();
    $admin = User::factory()->adminTenant($tenant)->create();
    $class = TenantContext::runFor($tenant->id, fn () => SchoolClass::query()->create([
        'name' => 'Kelas Kosong',
        'academic_year' => '2026/2027',
    ]));

    $this->actingAs($admin)
        ->delete(route('tenant.classes.destroy', $class))
        ->assertRedirect(route('tenant.classes.index'))
        ->assertSessionHasNoErrors();

    expect(TenantContext::runFor($tenant->id, fn () => SchoolClass::query()->whereKey($class->id)->exists()))->toBeFalse()
        ->and(TenantContext::runFor($tenant->id, fn () => AuditLog::query()->where('event', 'class.deleted')->exists()))->toBeTrue();
});

test('admin tenant lain tidak dapat mengubah atau menghapus kelas tenant lain', function () {
    $tenantA = Tenant::factory()->create();
    $tenantB = Tenant::factory()->create();
    $adminB = User::factory()->adminTenant($tenantB)->create();
    $class = makeClassWithStudent($tenantA, 'X PPLG 1');

    $this->actingAs($adminB)
        ->put(route('tenant.classes.update', $class), [
            'name' => 'Diretas',
            'academic_year' => '2026/2027',
        ])
        ->assertNotFound();

    $this->actingAs($adminB)
        ->delete(route('tenant.classes.destroy', $class))
        ->assertNotFound();

    $fresh = TenantContext::runFor($tenantA->id, fn () => SchoolClass::query()->find($class->id));
    expect($fresh->name)->toBe('X PPLG 1');
});

test('siswa dan super admin tidak dapat mengakses manajemen kelas', function () {
    $tenant = Tenant::factory()->create();
    $student = User::factory()->student($tenant)->create(['username' => '30002']);
    $superAdmin = User::factory()->superAdmin()->create();

    $this->actingAs($student)->get(route('tenant.classes.index'))->assertForbidden();
    $this->actingAs($student)->post(route('tenant.classes.store'), [
        'name' => 'Kelas Liar',
        'academic_year' => '2026/2027',
    ])->assertForbidden();
    $this->actingAs($superAdmin)->get(route('tenant.classes.index'))->assertForbidden();
});

test('form tambah siswa memakai daftar kelas dan menolak kelas tenant lain', function () {
    $tenantA = Tenant::factory()->create();
    $tenantB = Tenant::factory()->create();
    $adminA = User::factory()->adminTenant($tenantA)->create();
    $classA = TenantContext::runFor($tenantA->id, fn () => SchoolClass::query()->create([
        'name' => 'X PPLG 1',
        'academic_year' => '2026/2027',
    ]));
    $classB = TenantContext::runFor($tenantB->id, fn () => SchoolClass::query()->create([
        'name' => 'X PPLG 9',
        'academic_year' => '2026/2027',
    ]));

    $this->actingAs($adminA)
        ->get(route('tenant.students.create'))
        ->assertOk()
        ->assertSee('X PPLG 1')
        ->assertDontSee('X PPLG 9');

    $this->actingAs($adminA)
        ->post(route('tenant.students.store'), [
            'school_class_id' => $classB->id,
            'nis' => '40001',
            'full_name' => 'Siswa Lintas',
        ])
        ->assertSessionHasErrors('school_class_id');

    $this->actingAs($adminA)
        ->post(route('tenant.students.store'), [
            'school_class_id' => $classA->id,
            'nis' => '40001',
            'full_name' => 'Siswa Valid',
        ])
        ->assertRedirect(route('tenant.students.index'))
        ->assertSessionHas('new_credentials');

    expect(TenantContext::runFor($tenantA->id, fn () => Student::query()->where('nis', '40001')->first()->school_class_id))
        ->toBe($classA->id);
});

test('filter daftar siswa berdasarkan kelas', function () {
    $tenant = Tenant::factory()->create();
    $admin = User::factory()->adminTenant($tenant)->create();
    $classA = makeClassWithStudent($tenant, 'X PPLG 1');
    $classB = TenantContext::runFor($tenant->id, fn () => SchoolClass::query()->create([
        'name' => 'XI AKL 1',
        'academic_year' => '2026/2027',
    ]));

    $this->actingAs($admin)
        ->get(route('tenant.students.index', ['school_class_id' => $classB->id]))
        ->assertOk()
        ->assertDontSee('Siswa Kelas');

    $this->actingAs($admin)
        ->get(route('tenant.students.index', ['school_class_id' => $classA->id]))
        ->assertOk()
        ->assertSee('Siswa Kelas');
});
