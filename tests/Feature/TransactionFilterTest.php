<?php

use App\Enums\TransactionType;
use App\Models\SavingsAccount;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Tenant;
use App\Models\Transaction;
use App\Models\User;
use App\Services\TransactionService;
use App\Support\TenantContext;
use Illuminate\Support\Carbon;

beforeEach(function () {
    TenantContext::clear();
    $this->app['auth']->forgetGuards();
});

afterEach(function () {
    TenantContext::clear();
});

function seedFilterStudent(Tenant $tenant, string $nis, string $name): Student
{
    $schoolClass = TenantContext::runFor($tenant->id, fn () => SchoolClass::query()->firstOrCreate([
        'tenant_id' => $tenant->id,
        'name' => 'Kelas 9A',
    ]));

    $user = User::factory()->student($tenant)->create([
        'name' => $name,
        'username' => $nis,
        'password' => 'rahasia123',
        'is_active' => true,
    ]);

    $student = TenantContext::runFor($tenant->id, function () use ($user, $schoolClass, $nis, $name) {
        $student = new Student([
            'school_class_id' => $schoolClass->id,
            'nis' => $nis,
            'full_name' => $name,
            'is_active' => true,
        ]);
        $student->forceFill(['user_id' => $user->id])->save();

        return $student;
    });

    TenantContext::runFor($tenant->id, fn () => SavingsAccount::query()->create([
        'tenant_id' => $tenant->id,
        'student_id' => $student->id,
        'account_number' => sprintf('%03d%06d', $tenant->id, $student->id),
        'balance' => 100000,
    ]));

    return $student;
}

test('filter transaksi menyaring berdasarkan tanggal, jenis, dan siswa', function () {
    $tenant = Tenant::factory()->create();
    $admin = User::factory()->adminTenant($tenant)->create();
    $studentA = seedFilterStudent($tenant, '30001', 'Ani');
    $studentB = seedFilterStudent($tenant, '30002', 'Budi');
    $service = app(TransactionService::class);
    $base = now()->startOfDay();

    Carbon::setTestNow($base->copy()->setTime(8, 0));
    $depositA = TenantContext::runFor(
        $tenant->id,
        fn () => $service->record($studentA, TransactionType::Deposit, '10000', $admin, null, 'Deposit Ani')
    );

    Carbon::setTestNow($base->copy()->setTime(9, 0));
    TenantContext::runFor(
        $tenant->id,
        fn () => $service->reverse($depositA, $admin, 'Koreksi Ani')
    );

    Carbon::setTestNow($base->copy()->addDays(5)->setTime(10, 0));
    TenantContext::runFor(
        $tenant->id,
        fn () => $service->record($studentB, TransactionType::Withdrawal, '5000', $admin, null, 'Tarik Budi')
    );

    Carbon::setTestNow();

    $all = TenantContext::runFor($tenant->id, fn () => Transaction::query()->filtered([])->count());
    expect($all)->toBe(3);

    $onlyDeposits = TenantContext::runFor($tenant->id, fn () => Transaction::query()->filtered(['type' => 'deposit'])->count());
    expect($onlyDeposits)->toBe(1);

    $onlyKoreksi = TenantContext::runFor($tenant->id, fn () => Transaction::query()->filtered(['type' => 'koreksi'])->count());
    expect($onlyKoreksi)->toBe(1);

    $onlyWithdrawals = TenantContext::runFor($tenant->id, fn () => Transaction::query()->filtered(['type' => 'withdrawal'])->count());
    // Penarikan murni milik Budi; koreksi Ani tidak dihitung sebagai penarikan biasa.
    expect($onlyWithdrawals)->toBe(1);

    $onlyStudentB = TenantContext::runFor($tenant->id, fn () => Transaction::query()->filtered(['student_id' => $studentB->id])->count());
    expect($onlyStudentB)->toBe(1);

    $range = TenantContext::runFor($tenant->id, fn () => Transaction::query()->filtered([
        'from' => $base->toDateString(),
        'to' => $base->copy()->addDays(1)->toDateString(),
    ])->count());
    expect($range)->toBe(2);
});

test('halaman transaksi menerima filter valid dan menolak filter tidak valid', function () {
    $tenant = Tenant::factory()->create();
    $admin = User::factory()->adminTenant($tenant)->create();

    $this->actingAs($admin)
        ->get(route('tenant.transactions.index', ['type' => 'deposit', 'from' => now()->toDateString(), 'to' => now()->toDateString()]))
        ->assertOk();

    $this->actingAs($admin)
        ->get(route('tenant.transactions.index', ['from' => now()->toDateString(), 'to' => now()->subDay()->toDateString()]))
        ->assertSessionHasErrors('to');

    $this->actingAs($admin)
        ->get(route('tenant.transactions.index', ['type' => 'semua']))
        ->assertSessionHasErrors('type');
});

test('ekspor CSV menghormati filter dan memuat kolom koreksi', function () {
    $tenant = Tenant::factory()->create();
    $admin = User::factory()->adminTenant($tenant)->create();
    $student = seedFilterStudent($tenant, '30003', 'Citra');
    $service = app(TransactionService::class);

    $deposit = TenantContext::runFor(
        $tenant->id,
        fn () => $service->record($student, TransactionType::Deposit, '20000', $admin, null, '=SUM(1,2)')
    );
    TenantContext::runFor($tenant->id, fn () => $service->reverse($deposit, $admin, 'Koreksi'));

    $response = $this->actingAs($admin)->get(route('tenant.transactions.export', ['type' => 'koreksi']));

    $response->assertOk();
    $csv = $response->streamedContent();

    expect($csv)->toContain('Koreksi Dari')
        ->and($csv)->toContain($deposit->reference_number)
        ->and($csv)->toContain('Koreksi')
        ->and($csv)->not->toContain('Deposit');
});
