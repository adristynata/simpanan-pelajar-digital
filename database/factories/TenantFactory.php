<?php

namespace Database\Factories;

use App\Enums\SchoolLevel;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Tenant>
 */
class TenantFactory extends Factory
{
    protected $model = Tenant::class;

    public function definition(): array
    {
        $level = fake()->randomElement(SchoolLevel::cases());

        return [
            'name' => $level->value.' '.fake()->company(),
            'school_code' => strtoupper(Str::random(8)),
            'npsn' => (string) fake()->unique()->numberBetween(10000000, 99999999),
            'level' => $level,
            'address' => fake()->address(),
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }
}
