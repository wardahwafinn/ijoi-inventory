<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Ingredient;
use Illuminate\Database\Seeder;

class IngredientSeeder extends Seeder
{
    public function run(): void
    {
        $ingredients = [
            'Dairy' => [['Fresh Milk', 'L'], ['Yogurt', 'pcs'], ['Cheddar Cheese', 'kg'], ['Butter', 'kg']],
            'Meat & Poultry' => [['Chicken Breast', 'kg'], ['Beef Mince', 'kg']],
            'Seafood' => [['Prawns', 'kg']],
            'Produce' => [['Lettuce', 'kg'], ['Tomatoes', 'kg'], ['Onions', 'kg']],
            'Dry Goods' => [['Basmati Rice', 'kg'], ['Cooking Oil', 'L'], ['Flour', 'kg']],
        ];

        foreach ($ingredients as $categoryName => $items) {
            $category = Category::create(['name' => $categoryName]);

            foreach ($items as [$name, $unit]) {
                Ingredient::create([
                    'name' => $name,
                    'category_id' => $category->id,
                    'unit' => $unit,
                    'quantity' => rand(5, 50),
                    'reorder_level' => 5,
                ]);
            }
        }
    }
}
