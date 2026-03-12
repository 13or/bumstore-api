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
     */
    public function run(): void
    {
        $this->call([
            RolesAndPermissionsSeeder::class,
            CurrencySeeder::class,
            UnitSeeder::class,
            MotifSeeder::class,
            LedgerAccountSeeder::class,
            DepotSeeder::class,
            PointOfSaleSeeder::class,
            CashRegisterSeeder::class,
            UserSeeder::class,
        ]);
    }
}
