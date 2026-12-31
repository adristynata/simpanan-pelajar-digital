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

beforeEach(function () {
    TenantContext::clear();
    $this->app['auth']->forgetGuards();
});

afterEach(function () {
    TenantContext::clear();
});

function makeReversalStudent(Tenant $tenant, string $nis, bool $active = true): Student
{
    $schoolClass = TenantContext::runFor($tenant->id, fn () => SchoolClass::query()->firstOrCreate([
        'tenant_id' => $tenant->id,
        'name' => 'Kelas 8A',
    ]));

    $user = User::factory()->student($tenant)->create([
        'name' => "Siswa {$nis}",
        'username' => $nis,
        'password' => 'rahasia123',
        'is_active' => $active,
    ]);

    return TenantContext::runFor($tenant->id, function () use ($user, $schoolClass, $nis, $active) {
        $student = new Student([
            'school_class_id' => $schoolClass->id,
            'nis' => $nis,
            'full_name' => "Siswa {$nis}",
            'is_active' => $active,
        ]);
        $student->forceFill(['user_id' => $user->id])->save();

        return $student;
    });
}

function makeReversalAccount(Tenant $tenant, Student $student, float $balance = 0): SavingsAccount
{
    return TenantContext::runFor($tenant->id, fn () => SavingsAccount::query()->create([
        'tenant_id' => $tenant->id,
        'student_id' => $student->id,
        'account_number' => sprintf('%03d%06d', $tenant->id, $student->id),
        'balance' => $balance,
    ]));
}

test('membatalkan setoran membuat entri koreksi dan mengembalikan saldo', function () {
    $tenant = Tenant::factory()->create();
    $admin = User::factory()->adminTenant($tenant)->create();
    $student = makeReversalStudent($tenant, '20001');
    $account = makeReversalAccount($tenant, $student);
    $service = app(TransactionService::class);

    $deposit = TenantContext::runFor(
        $tenant->id,
        fn () => $service->record($student, TransactionType::Deposit, '75000', $admin)
    );

    $reversal = TenantContext::runFor(
        $tenant->id,
        fn () => $service->reverse($deposit, $admin, 'Salah input nominal', Str::uuid()->toString())
    );

    expect($reversal->reversal_of_id)->toBe($deposit->id)
        ->and($reversal->type)->toBe(TransactionType::Withdrawal)
        ->and((string) $reversal->amount)->toBe('75000.00')
        ->and(str_starts_with($reversal->reference_number, 'REV-'))->toBeTrue()
        ->and((string) $account->fresh()->balance)->toBe('0.00')
        ->and((string) $deposit->fresh()->amount)->toBe('75000.00');

    // Transaksi asal tetap ada (append-only) dan saldo tercatat benar di kedua entri.
    expect(TenantContext::runFor($tenant->id, fn () => Transaction::query()->where('student_id', $student->id)->count()))->toBe(2)
        ->and((string) $reversal->balance_before)->toBe('75000.00')
        ->and((string) $reversal->balance_after)->toBe('0.00');
});

test('membatalkan penarikan mengembalikan saldo', function () {
    $tenant = Tenant::factory()->create();
    $admin = User::factory()->adminTenant($tenant)->create();
    $student = makeReversalStudent($tenant, '20002');
    $account = makeReversalAccount($tenant, $student, 100000);
    $service = app(TransactionService::class);

    $withdrawal = TenantContext::runFor(
        $tenant->id,
        fn () => $service->record($student, TransactionType::Withdrawal, '40000', $admin)
    );
    expect((string) $account->fresh()->balance)->toBe('60000.00');

    $reversal = TenantContext::runFor(
        $tenant->id,
        fn () => $service->reverse($withdrawal, $admin, 'Siswa batal tarik')
    );

    expect($reversal->type)->toBe(TransactionType::Deposit)
        ->and((string) $account->fresh()->balance)->toBe('100000.00');
});

test('koreksi setoran ditolak bila saldo sudah terpakai', function () {
    $tenant = Tenant::factory()->create();
    $admin = User::factory()->adminTenant($tenant)->create();
    $student = makeReversalStudent($tenant, '20003');
    $account = makeReversalAccount($tenant, $student);
    $service = app(TransactionService::class);

    $deposit = TenantContext::runFor(
        $tenant->id,
        fn () => $service->record($student, TransactionType::Deposit, '50000', $admin)
    );
    TenantContext::runFor(
        $tenant->id,
        fn () => $service->record($student, TransactionType::Withdrawal, '30000', $admin)
    );

    expect(fn () => TenantContext::runFor(
        $tenant->id,
        fn () => $service->reverse($deposit, $admin, 'Salah input')
    ))->toThrow(InsufficientBalanceException::class, 'Saldo tidak mencukupi');

    expect((string) $account->fresh()->balance)->toBe('20000.00')
        ->and(TenantContext::runFor($tenant->id, fn () => Transaction::query()->whereNotNull('reversal_of_id')->count()))->toBe(0);
});

test('satu transaksi hanya dapat dibatalkan sekali', function () {
    $tenant = Tenant::factory()->create();
    $admin = User::factory()->adminTenant($tenant)->create();
    $student = makeReversalStudent($tenant, '20004');
    makeReversalAccount($tenant, $student, 50000);
    $service = app(TransactionService::class);

    $deposit = TenantContext::runFor(
        $tenant->id,
        fn () => $service->record($student, TransactionType::Deposit, '10000', $admin)
    );

    TenantContext::runFor($tenant->id, fn () => $service->reverse($deposit, $admin, 'Koreksi pertama'));

    expect(fn () => TenantContext::runFor(
        $tenant->id,
        fn () => $service->reverse($deposit, $admin, 'Koreksi kedua')
    ))->toThrow(InvalidTransactionException::class, 'sudah pernah dibatalkan');
});

test('entri koreksi tidak dapat dibatalkan lagi', function () {
    $tenant = Tenant::factory()->create();
    $admin = User::factory()->adminTenant($tenant)->create();
    $student = makeReversalStudent($tenant, '20005');
    makeReversalAccount($tenant, $student, 50000);
    $service = app(TransactionService::class);

    $deposit = TenantContext::runFor(
        $tenant->id,
        fn () => $service->record($student, TransactionType::Deposit, '10000', $admin)
    );
    $reversal = TenantContext::runFor($tenant->id, fn () => $service->reverse($deposit, $admin, 'Koreksi'));

    expect(fn () => TenantContext::runFor(
        $tenant->id,
        fn () => $service->reverse($reversal, $admin, 'Koreksi dari koreksi')
    ))->toThrow(InvalidTransactionException::class, 'tidak dapat dibatalkan lagi');
});

test('idempotency key koreksi yang sama tidak menggandakan entri koreksi', function () {
    $tenant = Tenant::factory()->create();
    $admin = User::factory()->adminTenant($tenant)->create();
    $student = makeReversalStudent($tenant, '20006');
    $account = makeReversalAccount($tenant, $student, 50000);
    $service = app(TransactionService::class);

    $deposit = TenantContext::runFor(
        $tenant->id,
        fn () => $service->record($student, TransactionType::Deposit, '10000', $admin)
    );
    $key = Str::uuid()->toString();

    $first = TenantContext::runFor($tenant->id, fn () => $service->reverse($deposit, $admin, 'Koreksi', $key));
    $second = TenantContext::runFor($tenant->id, fn () => $service->reverse($deposit, $admin, 'Koreksi', $key));

    expect($second->id)->toBe($first->id)
        ->and((string) $account->fresh()->balance)->toBe('50000.00')
        ->and(TenantContext::runFor($tenant->id, fn () => Transaction::query()->whereNotNull('reversal_of_id')->count()))->toBe(1);
});

test('admin tenant lain tidak dapat membatalkan transaksi', function () {
    $tenantA = Tenant::factory()->create();
    $tenantB = Tenant::factory()->create();
    $adminA = User::factory()->adminTenant($tenantA)->create();
    $adminB = User::factory()->adminTenant($tenantB)->create();
    $student = makeReversalStudent($tenantA, '20007');
    makeReversalAccount($tenantA, $student, 50000);
    $service = app(TransactionService::class);

    $deposit = TenantContext::runFor(
        $tenantA->id,
        fn () => $service->record($student, TransactionType::Deposit, '10000', $adminA)
    );

    expect(fn () => $service->reverse($deposit, $adminB, 'Coba lintas tenant'))
        ->toThrow(InvalidTransactionException::class, 'Akses lintas tenant ditolak');
});

test('transaksi siswa nonaktif tetap dapat dikoreksi', function () {
    $tenant = Tenant::factory()->create();
    $admin = User::factory()->adminTenant($tenant)->create();
    $student = makeReversalStudent($tenant, '20008');
    $account = makeReversalAccount($tenant, $student, 50000);
    $service = app(TransactionService::class);

    $deposit = TenantContext::runFor(
        $tenant->id,
        fn () => $service->record($student, TransactionType::Deposit, '10000', $admin)
    );

    TenantContext::runFor($tenant->id, fn () => $student->update(['is_active' => false]));

    $reversal = TenantContext::runFor($tenant->id, fn () => $service->reverse($deposit, $admin, 'Koreksi data historis'));

    expect($reversal->reversal_of_id)->toBe($deposit->id)
        ->and((string) $account->fresh()->balance)->toBe('50000.00');
});

test('halaman transaksi menampilkan tombol batalkan dan menolak reversal via form untuk non-admin', function () {
    $tenant = Tenant::factory()->create();
    $admin = User::factory()->adminTenant($tenant)->create();
    $student = makeReversalStudent($tenant, '20009');
    makeReversalAccount($tenant, $student, 50000);
    $service = app(TransactionService::class);

    $deposit = TenantContext::runFor(
        $tenant->id,
        fn () => $service->record($student, TransactionType::Deposit, '10000', $admin)
    );

    $this->actingAs($admin)
        ->get(route('tenant.transactions.index'))
        ->assertOk()
        ->assertSee('Batalkan');

    $this->actingAs($admin)
        ->post(route('tenant.transactions.reverse', $deposit), [
            'notes' => 'Salah input',
            'idempotency_key' => Str::uuid()->toString(),
        ])
        ->assertRedirect(route('tenant.transactions.index'));

    expect(TenantContext::runFor($tenant->id, fn () => Transaction::query()->whereNotNull('reversal_of_id')->count()))->toBe(1);
});

test('form batalkan menolak alasan kosong dan transaksi koreksi', function () {
    $tenant = Tenant::factory()->create();
    $admin = User::factory()->adminTenant($tenant)->create();
    $student = makeReversalStudent($tenant, '20010');
    makeReversalAccount($tenant, $student, 50000);
    $service = app(TransactionService::class);

    $deposit = TenantContext::runFor(
        $tenant->id,
        fn () => $service->record($student, TransactionType::Deposit, '10000', $admin)
    );

    $this->actingAs($admin)
        ->post(route('tenant.transactions.reverse', $deposit), [
            'notes' => '',
            'idempotency_key' => Str::uuid()->toString(),
        ])
        ->assertSessionHasErrors('notes');

    $reversal = TenantContext::runFor($tenant->id, fn () => $service->reverse($deposit, $admin, 'Koreksi'));

    $this->actingAs($admin)
        ->post(route('tenant.transactions.reverse', $reversal), [
            'notes' => 'Coba koreksi lagi',
            'idempotency_key' => Str::uuid()->toString(),
        ])
        ->assertForbidden();
});

test('form tambah transaksi tidak menerima jenis reversal', function () {
    $tenant = Tenant::factory()->create();
    $admin = User::factory()->adminTenant($tenant)->create();
    $student = makeReversalStudent($tenant, '20011');
    makeReversalAccount($tenant, $student, 50000);

    $this->actingAs($admin)
        ->post(route('tenant.transactions.store'), [
            'student_id' => $student->id,
            'type' => 'reversal',
            'amount' => 10000,
            'idempotency_key' => Str::uuid()->toString(),
        ])
        ->assertSessionHasErrors('type');
});

test('idempotency key yang dipakai dengan nominal berbeda ditolak', function () {
    $tenant = Tenant::factory()->create();
    $admin = User::factory()->adminTenant($tenant)->create();
    $student = makeReversalStudent($tenant, '20012');
    $account = makeReversalAccount($tenant, $student, 50000);
    $service = app(TransactionService::class);
    $key = Str::uuid()->toString();

    TenantContext::runFor(
        $tenant->id,
        fn () => $service->record($student, TransactionType::Deposit, '10000', $admin, $key)
    );

    expect(fn () => TenantContext::runFor(
        $tenant->id,
        fn () => $service->record($student, TransactionType::Deposit, '20000', $admin, $key)
    ))->toThrow(InvalidTransactionException::class, 'sudah dipakai untuk transaksi lain');

    expect((string) $account->fresh()->balance)->toBe('60000.00');
});

test('idempotency key yang dipakai untuk siswa berbeda ditolak', function () {
    $tenant = Tenant::factory()->create();
    $admin = User::factory()->adminTenant($tenant)->create();
    $studentA = makeReversalStudent($tenant, '20013');
    $studentB = makeReversalStudent($tenant, '20014');
    makeReversalAccount($tenant, $studentA, 50000);
    $accountB = makeReversalAccount($tenant, $studentB, 50000);
    $service = app(TransactionService::class);
    $key = Str::uuid()->toString();

    TenantContext::runFor(
        $tenant->id,
        fn () => $service->record($studentA, TransactionType::Deposit, '10000', $admin, $key)
    );

    expect(fn () => TenantContext::runFor(
        $tenant->id,
        fn () => $service->record($studentB, TransactionType::Deposit, '10000', $admin, $key)
    ))->toThrow(InvalidTransactionException::class, 'sudah dipakai untuk transaksi lain');

    expect((string) $accountB->fresh()->balance)->toBe('50000.00');
});
