<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Unit;

class UnitSeeder extends Seeder
{
    public function run()
    {

        Unit::create([
            'name' => 'Pièce',
            'symbol' => 'Pc(s)',
            'is_active' => true,
        ]);
        Unit::create([
            'name' => 'Kilogramme',
            'symbol' => 'Kg(s)',
            'is_active' => true,
        ]);
        Unit::create([
            'name' => 'Litre',
            'symbol' => 'l(s)',
            'is_active' => true,
        ]);

        Unit::create([
            'name' => 'Carton',
            'symbol' => 'Carton(s)',
            'is_active' => true,
        ]);

        Unit::create([
            'name' => 'Sizaine',
            'symbol' => 'Szn(s)',
            'is_active' => true,
        ]);

        Unit::create([
            'name' => 'Douzaine',
            'symbol' => 'Dzn(s)',
            'is_active' => true,
        ]);
    }
}
