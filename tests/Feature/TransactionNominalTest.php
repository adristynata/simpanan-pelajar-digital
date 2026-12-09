<?php

use App\Enums\TransactionType;
use App\Exceptions\InsufficientBalanceException;
use App\Exceptions\InvalidTransactionException;
use App\Models\SavingsAccount;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Tenant;
use App\Models\Transaction;
use App\Models\User;
use App\Services\TransactionService;
use App\Support\TenantContext;
use Illuminate\Support\Str;
use RuntimeException;

beforeEach(function () {
    TenantContext::clear();
    $this->app['auth']->forgetGuards();
});

afterEach(function () {
    TenantContext::clear();
});

function makeNominalStudent(Tenant $tenant, string $nis, string $password = 'rahasia123'): Student
{
    $schoolClass = TenantContext::runFor($tenant->id, fn () => SchoolClass::query()->create([
        'tenant_id' => $tenant->id,
        'name' => 'Kelas 7A',
    ]));

    $user = User::factory()->student($tenant)->create([
        'name' => "Siswa {$nis}",
        'username' => $nis,
        'password' => $password,
        'is_active' => true,
    ]);

    return TenantContext::runFor($tenant->id, function () use ($user, $schoolClass, $nis) {
        $student = new Student([
            'school_class_id' => $schoolClass->id,
            'nis' => $nis,
            'full_name' => "Siswa {$nis}",
            'is_active' => true,
        ]);
        $student->forceFill(['user_id' => $user->id])->save();

        return $student;
    });
}

function makeNominalAccount(Tenant $tenant, Student $student, float $balance = 0): SavingsAccount
{
    return TenantContext::runFor($tenant->id, fn () => SavingsAccount::query()->create([
        'tenant_id' => $tenant->id,
        'student_id' => $student->id,
        'account_number' => sprintf('%03d%06d', $tenant->id, $student->id),
        'balance' => $balance,
    ]));
}

test('deposit dan withdrawal menghitung saldo dengan presisi 2 desimal', function () {
    $tenant = Tenant::factory()->create();
    $admin = User::factory()->adminTenant($tenant)->create();
    $student = makeNominalStudent($tenant, '10001');
    $account = makeNominalAccount($tenant, $student);

    $service = app(TransactionService::class);
    $record = fn (TransactionType $type, string $amount) => TenantContext::runFor(
        $tenant->id,
        fn () => $service->record($student, $type, $amount, $admin)
    );

    $deposit = $record(TransactionType::Deposit, '150000.50');
    expect((string) $deposit->amount)->toBe('150000.50')
        ->and((string) $deposit->balance_before)->toBe('0.00')
        ->and((string) $deposit->balance_after)->toBe('150000.50')
        ->and((string) $account->fresh()->balance)->toBe('150000.50');

    $withdrawal = $record(TransactionType::Withdrawal, '25000.25');
    expect((string) $withdrawal->amount)->toBe('25000.25')
        ->and((string) $withdrawal->balance_before)->toBe('150000.50')
        ->and((string) $withdrawal->balance_after)->toBe('125000.25')
        ->and((string) $account->fresh()->balance)->toBe('125000.25');
});

test('withdrawal melebihi saldo ditolak dan saldo tidak berubah', function () {
    $tenant = Tenant::factory()->create();
    $admin = User::factory()->adminTenant($tenant)->create();
    $student = makeNominalStudent($tenant, '10002');
    $account = makeNominalAccount($tenant, $student, 100000);

    $service = app(TransactionService::class);

    expect(fn () => TenantContext::runFor(
        $tenant->id,
        fn () => $service->record($student, TransactionType::Withdrawal, '100000.01', $admin)
    ))->toThrow(InsufficientBalanceException::class, 'Saldo tidak mencukupi');

    expect((string) $account->fresh()->balance)->toBe('100000.00')
        ->and(Transaction::query()->where('student_id', $student->id)->count())->toBe(0);
});

test('akumulasi transaksi desimal kecil tetap presisi tanpa error pembulatan float', function () {
    $tenant = Tenant::factory()->create();
    $admin = User::factory()->adminTenant($tenant)->create();
    $student = makeNominalStudent($tenant, '10003');
    $account = makeNominalAccount($tenant, $student);

    $service = app(TransactionService::class);
    $record = fn (TransactionType $type, string $amount) => TenantContext::runFor(
        $tenant->id,
        fn () => $service->record($student, $type, $amount, $admin, Str::uuid()->toString())
    );

    // 0.1 + 0.2 = 0.3 klasik error float kalau tidak pakai bcmath
    $record(TransactionType::Deposit, '0.10');
    $record(TransactionType::Deposit, '0.20');
    $record(TransactionType::Withdrawal, '0.15');

    expect((string) $account->fresh()->balance)->toBe('0.15')
        ->and(bccomp((string) $account->fresh()->balance, '0.15', 2))->toBe(0);
});

test('idempotency key ganda tidak menggandakan transaksi atau saldo', function () {
    $tenant = Tenant::factory()->create();
    $admin = User::factory()->adminTenant($tenant)->create();
    $student = makeNominalStudent($tenant, '10004');
    makeNominalAccount($tenant, $student);

    $service = app(TransactionService::class);
    $key = Str::uuid()->toString();

    $first = TenantContext::runFor(
        $tenant->id,
        fn () => $service->record($student, TransactionType::Deposit, '50000', $admin, $key)
    );
    $second = TenantContext::runFor(
        $tenant->id,
        fn () => $service->record($student, TransactionType::Deposit, '50000', $admin, $key)
    );

    expect($second->id)->toBe($first->id)
        ->and(TenantContext::runFor($tenant->id, fn () => Transaction::query()->where('student_id', $student->id)->count()))->toBe(1)
        ->and(TenantContext::runFor($tenant->id, fn () => $first->savingsAccount()->first()?->balance))->toBe('50000.00');
});

test('nominal 0 atau negatif ditolak', function () {
    $tenant = Tenant::factory()->create();
    $admin = User::factory()->adminTenant($tenant)->create();
    $student = makeNominalStudent($tenant, '10005');
    makeNominalAccount($tenant, $student);

    $service = app(TransactionService::class);

    expect(fn () => TenantContext::runFor(
        $tenant->id,
        fn () => $service->record($student, TransactionType::Deposit, '0', $admin)
    ))->toThrow(InvalidTransactionException::class, 'Nominal transaksi harus lebih dari 0')
        ->and(fn () => TenantContext::runFor(
            $tenant->id,
            fn () => $service->record($student, TransactionType::Deposit, '-500', $admin)
        ))->toThrow(InvalidTransactionException::class);
});

test('admin dari bank lain tidak bisa mencatat transaksi lintas tenant', function () {
    $tenantA = Tenant::factory()->create();
    $tenantB = Tenant::factory()->create();
    $adminB = User::factory()->adminTenant($tenantB)->create();
    $student = makeNominalStudent($tenantA, '10006');
    makeNominalAccount($tenantA, $student);

    $service = app(TransactionService::class);

    expect(fn () => $service->record($student, TransactionType::Deposit, '10000', $adminB))
        ->toThrow(InvalidTransactionException::class, 'Akses lintas tenant ditolak');
});

test('transaksi bersifat append-only: tidak bisa diubah atau dihapus', function () {
    $tenant = Tenant::factory()->create();
    $admin = User::factory()->adminTenant($tenant)->create();
    $student = makeNominalStudent($tenant, '10007');
    makeNominalAccount($tenant, $student);

    $service = app(TransactionService::class);
    $transaction = TenantContext::runFor(
        $tenant->id,
        fn () => $service->record($student, TransactionType::Deposit, '10000', $admin)
    );

    expect(fn () => $transaction->update(['amount' => 999999]))
        ->toThrow(RuntimeException::class)
        ->and(fn () => $transaction->delete())
        ->toThrow(RuntimeException::class);
});