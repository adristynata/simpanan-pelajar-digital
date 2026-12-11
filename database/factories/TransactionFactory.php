<?php

namespace Database\Factories;

use App\Enums\TransactionType;
use App\Models\Transaction;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Transaction>
 */
class TransactionFactory extends Factory
{
    protected $model = Transaction::class;

    public function definition(): array
    {
        return [
            'savings_account_id' => null,
            'student_id' => null,
            'recorded_by' => null,
            'reference_number' => 'TRX-'.now()->format('YmdHis').'-'.strtoupper(fake()->lexify('??????')),
            'idempotency_key' => null,
            'type' => fake()->randomElement(TransactionType::cases()),
            'amount' => '0.00',
            'balance_before' => '0.00',
            'balance_after' => '0.00',
            'notes' => null,
            'transacted_at' => now(),
        ];
    }
}
