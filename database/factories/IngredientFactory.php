<?php

namespace Database\Factories;

use App\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<\App\Models\Ingredient>
 */
class IngredientFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => ucfirst(fake()->unique()->word()),
            'category_id' => Category::factory(),
            'unit' => 'kg',
            'quantity' => fake()->numberBetween(1, 50),
            'reorder_level' => 5,
        ];
    }
}
