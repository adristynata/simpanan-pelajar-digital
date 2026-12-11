<?php

namespace Database\Factories;

use App\Models\SavingsAccount;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SavingsAccount>
 */
class SavingsAccountFactory extends Factory
{
    protected $model = SavingsAccount::class;

    public function definition(): array
    {
        return [
            'student_id' => null,
            'account_number' => fake()->numerify('###'),
            'balance' => '0.00',
            'current_streak' => 0,
            'longest_streak' => 0,
            'last_deposit_week' => null,
        ];
    }
}
