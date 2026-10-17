<?php

namespace Database\Factories;

use App\Models\Ingredient;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<\App\Models\ExpiryRecord>
 */
class ExpiryRecordFactory extends Factory
{
    public function definition(): array
    {
        return [
            'ingredient_id' => Ingredient::factory(),
            'batch_number' => 'B-'.fake()->unique()->numberBetween(1000, 9999),
            'quantity' => fake()->numberBetween(1, 40),
            'unit' => 'kg',
            'received_date' => today()->subDays(5),
            'expiry_date' => today()->addDays(30),
            'storage_location' => 'Chiller',
            'inventory_status' => 'active',
        ];
    }

    /** Expires in $days days (negative = already expired). */
    public function expiresIn(int $days): static
    {
        return $this->state(fn () => [
            'received_date' => today()->addDays(min($days, 0) - 5),
            'expiry_date' => today()->addDays($days),
        ]);
    }
}
