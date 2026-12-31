<?php

namespace App\Services;

use App\Enums\TransactionType;
use App\Events\TransactionRecorded;
use App\Exceptions\InsufficientBalanceException;
use App\Exceptions\InvalidTransactionException;
use App\Models\SavingsAccount;
use App\Models\Student;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class TransactionService
{
    public function __construct(private readonly AuditService $audit) {}

    /**
     * Record a deposit or withdrawal atomically with pessimistic row locking and idempotency support.
     */
    public function record(
        Student $student,
        TransactionType $type,
        float|int|string $amount,
        User $actor,
        ?string $idempotencyKey = null,
        ?string $notes = null,
    ): Transaction {
        if ((int) $student->tenant_id !== (int) $actor->tenant_id) {
            throw new InvalidTransactionException('Akses lintas tenant ditolak.');
        }

        if (! $student->is_active) {
            throw new InvalidTransactionException('Akun siswa tidak aktif.');
        }

        $normalizedAmount = $this->normalizeAmount($amount);

        return DB::transaction(function () use ($student, $type, $normalizedAmount, $actor, $idempotencyKey, $notes): Transaction {
            /** @var SavingsAccount|null $account */
            $account = SavingsAccount::query()
                ->where('tenant_id', $student->tenant_id)
                ->where('student_id', $student->id)
                ->lockForUpdate()
                ->first();

            if (! $account) {
                throw new InvalidTransactionException('Rekening tabungan siswa tidak ditemukan.');
            }

            // Cek idempotensi SETELAH rekening terkunci, supaya pengiriman ganda tidak lolos bersamaan.
            $existing = $this->findByIdempotencyKey($student, $idempotencyKey);
            if ($existing) {
                $this->assertIdempotentMatch($existing, $student, $type, $normalizedAmount);

                return $existing;
            }

            return $this->createEntry(
                student: $student,
                account: $account,
                type: $type,
                amount: $normalizedAmount,
                actor: $actor,
                idempotencyKey: $idempotencyKey,
                notes: $notes,
                referencePrefix: 'TRX',
                reversalOfId: null,
                auditEvent: 'transaction.'.$type->value,
            );
        }, attempts: 3);
    }

    /**
     * Batalkan (koreksi) transaksi dengan entri lawan. Transaksi asal tidak diubah atau dihapus.
     */
    public function reverse(
        Transaction $original,
        User $actor,
        ?string $notes = null,
        ?string $idempotencyKey = null,
    ): Transaction {
        if ((int) $original->tenant_id !== (int) $actor->tenant_id) {
            throw new InvalidTransactionException('Akses lintas tenant ditolak.');
        }

        if ($original->reversal_of_id !== null) {
            throw new InvalidTransactionException('Transaksi koreksi tidak dapat dibatalkan lagi.');
        }

        $student = $original->student()->first();
        if (! $student) {
            throw new InvalidTransactionException('Siswa untuk transaksi ini tidak ditemukan.');
        }

        return DB::transaction(function () use ($original, $student, $actor, $notes, $idempotencyKey): Transaction {
            /** @var SavingsAccount|null $account */
            $account = SavingsAccount::query()
                ->where('tenant_id', $student->tenant_id)
                ->where('student_id', $student->id)
                ->lockForUpdate()
                ->first();

            if (! $account) {
                throw new InvalidTransactionException('Rekening tabungan siswa tidak ditemukan.');
            }

            $amount = $this->normalizeAmount($original->amount);
            $type = $original->type->opposite();

            $existing = $this->findByIdempotencyKey($student, $idempotencyKey);
            if ($existing) {
                $this->assertIdempotentMatch($existing, $student, $type, $amount);

                if ((int) $existing->reversal_of_id !== (int) $original->id) {
                    throw new InvalidTransactionException('Kunci pengiriman sudah dipakai untuk transaksi lain.');
                }

                return $existing;
            }

            if (Transaction::query()->where('reversal_of_id', $original->id)->exists()) {
                throw new InvalidTransactionException('Transaksi ini sudah pernah dibatalkan.');
            }

            return $this->createEntry(
                student: $student,
                account: $account,
                type: $type,
                amount: $amount,
                actor: $actor,
                idempotencyKey: $idempotencyKey,
                notes: $notes ?: 'Koreksi atas transaksi '.$original->reference_number,
                referencePrefix: 'REV',
                reversalOfId: $original->id,
                auditEvent: 'transaction.reversal',
            );
        }, attempts: 3);
    }

    private function createEntry(
        Student $student,
        SavingsAccount $account,
        TransactionType $type,
        string $amount,
        User $actor,
        ?string $idempotencyKey,
        ?string $notes,
        string $referencePrefix,
        ?int $reversalOfId,
        string $auditEvent,
    ): Transaction {
        $balanceBefore = number_format((float) $account->balance, 2, '.', '');

        if ($type === TransactionType::Withdrawal) {
            if (bccomp($balanceBefore, $amount, 2) < 0) {
                throw new InsufficientBalanceException(
                    'Saldo tidak mencukupi. Saldo saat ini Rp '.number_format((float) $balanceBefore, 0, ',', '.').'.'
                );
            }
            $balanceAfter = bcsub($balanceBefore, $amount, 2);
        } else {
            $balanceAfter = bcadd($balanceBefore, $amount, 2);
        }

        $account->balance = $balanceAfter;
        $account->save();

        $referenceNumber = $referencePrefix.'-'.now()->format('YmdHis').'-'.strtoupper(Str::random(6));

        $transaction = Transaction::query()->create([
            'tenant_id' => $student->tenant_id,
            'reversal_of_id' => $reversalOfId,
            'savings_account_id' => $account->id,
            'student_id' => $student->id,
            'recorded_by' => $actor->id,
            'reference_number' => $referenceNumber,
            'idempotency_key' => $idempotencyKey ?: null,
            'type' => $type,
            'amount' => $amount,
            'balance_before' => $balanceBefore,
            'balance_after' => $balanceAfter,
            'notes' => $notes,
            'transacted_at' => now(),
        ]);

        $this->audit->log(
            event: $auditEvent,
            auditable: $transaction,
            oldValues: ['balance' => $balanceBefore],
            newValues: [
                'reference_number' => $referenceNumber,
                'student_id' => $student->id,
                'type' => $type->value,
                'amount' => $amount,
                'balance' => $balanceAfter,
                'reversal_of_id' => $reversalOfId,
            ],
            tenantId: (int) $student->tenant_id,
            actor: $actor,
        );

        TransactionRecorded::dispatch($transaction);

        return $transaction;
    }

    private function normalizeAmount(float|int|string $amount): string
    {
        $normalizedAmount = number_format((float) $amount, 2, '.', '');

        if (bccomp($normalizedAmount, '0.00', 2) <= 0) {
            throw new InvalidTransactionException('Nominal transaksi harus lebih dari 0.');
        }

        return $normalizedAmount;
    }

    private function findByIdempotencyKey(Student $student, ?string $idempotencyKey): ?Transaction
    {
        if ($idempotencyKey === null || $idempotencyKey === '') {
            return null;
        }

        return Transaction::query()
            ->where('tenant_id', $student->tenant_id)
            ->where('idempotency_key', $idempotencyKey)
            ->first();
    }

    /**
     * Kunci idempotensi yang sama hanya boleh dipakai ulang untuk permintaan yang identik.
     * Kalau siswa, jenis, atau nominalnya berbeda, permintaan ditolak alih-alih mengembalikan
     * transaksi lama yang tidak berhubungan.
     */
    private function assertIdempotentMatch(
        Transaction $existing,
        Student $student,
        TransactionType $type,
        string $amount,
    ): void {
        $sameStudent = (int) $existing->student_id === (int) $student->id;
        $sameType = $existing->type === $type;
        $sameAmount = bccomp((string) $existing->amount, $amount, 2) === 0;

        if (! $sameStudent || ! $sameType || ! $sameAmount) {
            throw new InvalidTransactionException(
                'Kunci pengiriman sudah dipakai untuk transaksi lain. Muat ulang halaman lalu coba lagi.'
            );
        }
    }
}
