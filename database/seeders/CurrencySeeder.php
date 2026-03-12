<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Currency;

class CurrencySeeder extends Seeder
{
    public function run()
    {
        Currency::create([
            'code' => 'CDF',
            'name' => 'Franc Congolais',
            'symbol' => 'FC',
            'is_default' => true,
        ]);

        Currency::create([
            'code' => 'USD',
            'name' => 'Dollar Américain',
            'symbol' => '$',
            'is_default' => false,
        ]);
    }
}
