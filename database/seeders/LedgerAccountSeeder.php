<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\LedgerAccount;

class LedgerAccountSeeder extends Seeder
{
    public function run()
    {
        // ASSET, LIABILITY, EQUITY, REVENUE, EXPENSE
        $accounts = [
            ['code'=>'101','name'=>'Caisse principal', 'type' => 'ASSET'],
            ['code'=>'101POS','name'=>'Caisse POS', 'type' => 'ASSET'],
            ['code'=>'300','name'=>'Stock marchandises', 'type' => 'LIABILITY'],
            ['code'=>'400','name'=>'Clients', 'type' => 'EQUITY'],
            ['code'=>'401','name'=>'Fournisseur', 'type' => 'EQUITY'],
            ['code'=>'701','name'=>'Ventes', 'type' => 'REVENUE'],
        ];

        foreach ($accounts as $a) {
            LedgerAccount::firstOrCreate($a);
        }
    }
}
