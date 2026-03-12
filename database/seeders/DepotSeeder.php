<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Depot;

class DepotSeeder extends Seeder
{
    public function run()
    {
        Depot::create([
            'name' => 'Dépôt Central',
            'code' => "DEPOT-CENTRAL",
            'is_active' => true,
        ]);
    }
}
