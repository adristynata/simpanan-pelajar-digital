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

        $normalizedAmount = number_format((float) $amount, 2, '.', '');
        if (bccomp($normalizedAmount, '0.00', 2) <= 0) {
            throw new InvalidTransactionException('Nominal transaksi harus lebih dari 0.');
        }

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
            if ($idempotencyKey !== null && $idempotencyKey !== '') {
                $existing = Transaction::query()
                    ->where('tenant_id', $student->tenant_id)
                    ->where('idempotency_key', $idempotencyKey)
                    ->first();

                if ($existing) {
                    return $existing;
                }
            }

            $balanceBefore = number_format((float) $account->balance, 2, '.', '');

            if ($type === TransactionType::Withdrawal) {
                if (bccomp($balanceBefore, $normalizedAmount, 2) < 0) {
                    throw new InsufficientBalanceException(
                        'Saldo tidak mencukupi. Saldo saat ini Rp '.number_format((float) $balanceBefore, 0, ',', '.').'.'
                    );
                }
                $balanceAfter = bcsub($balanceBefore, $normalizedAmount, 2);
            } else {
                $balanceAfter = bcadd($balanceBefore, $normalizedAmount, 2);
            }

            $account->balance = $balanceAfter;
            $account->save();

            $referenceNumber = 'TRX-'.now()->format('YmdHis').'-'.strtoupper(Str::random(6));

            $transaction = Transaction::query()->create([
                'tenant_id' => $student->tenant_id,
                'savings_account_id' => $account->id,
                'student_id' => $student->id,
                'recorded_by' => $actor->id,
                'reference_number' => $referenceNumber,
                'idempotency_key' => $idempotencyKey ?: null,
                'type' => $type,
                'amount' => $normalizedAmount,
                'balance_before' => $balanceBefore,
                'balance_after' => $balanceAfter,
                'notes' => $notes,
                'transacted_at' => now(),
            ]);

            $this->audit->log(
                event: 'transaction.'.$type->value,
                auditable: $transaction,
                oldValues: ['balance' => $balanceBefore],
                newValues: [
                    'reference_number' => $referenceNumber,
                    'student_id' => $student->id,
                    'amount' => $normalizedAmount,
                    'balance' => $balanceAfter,
                ],
                tenantId: (int) $student->tenant_id,
                actor: $actor,
            );

            TransactionRecorded::dispatch($transaction);

            return $transaction;
        }, attempts: 3);
    }
}