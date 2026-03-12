<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\CashRegister;
use App\Models\PointOfSale;

class CashRegisterSeeder extends Seeder
{
    public function run()
    {
        CashRegister::create([
            'name' => 'Caisse Générale',
            'type' => 'GENERAL',
            'is_active' => true,
        ]);

        $pos = PointOfSale::first();

        CashRegister::create([
            'name' => 'Caisse ' . $pos->name .'('. $pos->code . ')',
            'type' => 'POS',
            'point_of_sale_id' => $pos->id,
            'is_active' => true,
        ]);
    }
}
