<?php

namespace Database\Seeders;

use App\Models\ExpiryRecord;
use App\Models\Ingredient;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Dates are relative to today, so there are always some Expired,
 * Expiring soon and Safe records to look at.
 */
class ExpiryRecordSeeder extends Seeder
{
    public function run(): void
    {
        $userIds = User::pluck('id');

        // [ingredient, batch, qty, unit, received (days from today), expires (days from today), location, notes]
        $records = [
            ['Fresh Milk', 'B-2210', 4, 'L', -6, 1, 'Chiller', 'Keep below 4°C'],
            ['Chicken Breast', 'B-2198', 18, 'kg', -2, 3, 'Chiller', null],
            ['Yogurt', 'B-2175', 12, 'pcs', -12, -3, 'Chiller', null],
            ['Lettuce', 'B-2204', 5, 'kg', -6, -1, 'Chiller', 'Check for wilting'],
            ['Basmati Rice', 'B-2101', 42, 'kg', -30, 161, 'Dry store', null],
            ['Cooking Oil', 'B-2150', 6, 'L', -20, 97, 'Dry store', null],
            ['Cheddar Cheese', 'B-2215', 3.5, 'kg', -10, 25, 'Chiller', null],
            ['Butter', 'B-2216', 2, 'kg', -5, 6, 'Chiller', null],
            ['Beef Mince', 'B-2220', 10, 'kg', -1, 2, 'Chiller', 'Use first'],
            ['Prawns', 'B-2190', 8, 'kg', -14, 60, 'Freezer', 'Keep at -18°C'],
            ['Tomatoes', 'B-2222', 7, 'kg', -3, 4, 'Chiller', null],
            ['Onions', 'B-2160', 20, 'kg', -8, 21, 'Pantry', null],
            ['Flour', 'B-2120', 25, 'kg', -40, 140, 'Dry store', null],
            ['Fresh Milk', 'B-2180', 6, 'L', -10, -2, 'Chiller', null],
        ];

        foreach ($records as [$ingredient, $batch, $qty, $unit, $received, $expires, $location, $notes]) {
            $by = $userIds->random();

            ExpiryRecord::create([
                'ingredient_id' => Ingredient::where('name', $ingredient)->value('id'),
                'batch_number' => $batch,
                'quantity' => $qty,
                'unit' => $unit,
                'received_date' => today()->addDays($received),
                'expiry_date' => today()->addDays($expires),
                'storage_location' => $location,
                'inventory_status' => 'active',
                'notes' => $notes,
                'created_by' => $by,
                'updated_by' => $by,
            ]);
        }
    }
}
