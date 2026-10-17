<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     *
     * Demo logins (local testing only, password for both: "password"):
     *   manager@ijoi.test  (Manager)
     *   staff@ijoi.test    (Staff)
     */
    public function run(): void
    {
        $manager = User::factory()->create([
            'name' => 'Farid',
            'email' => 'manager@ijoi.test',
            'role' => 'manager',
        ]);

        User::factory()->create([
            'name' => 'Wardah',
            'email' => 'staff@ijoi.test',
            'role' => 'staff',
        ]);

        $this->call([
            IngredientSeeder::class,
            ExpiryRecordSeeder::class,
        ]);
    }
}
