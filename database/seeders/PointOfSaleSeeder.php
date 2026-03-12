<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\PointOfSale;

class PointOfSaleSeeder extends Seeder
{
    public function run()
    {
        PointOfSale::create([
            'name' => 'POS Principal',
            'code' => 'POS-P',
            'address' => 'Adresse POS Principal',
            'is_active' => true,
        ]);
        PointOfSale::create([
            'name' => 'POS A',
            'code' => 'POS-A',
            'address' => 'Adresse POS A',
            'is_active' => true,
        ]);
        PointOfSale::create([
            'name' => 'POS B',
            'code' => 'POS-B',
            'address' => 'Adresse POS B',
            'is_active' => true,
        ]);
    }
}
