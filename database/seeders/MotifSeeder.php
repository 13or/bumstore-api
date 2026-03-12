<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Motif;

class MotifSeeder extends Seeder
{
    public function run()
    {
        $motifs = [
            ['name'=>'Vente POS','domain'=>'STOCK', 'type' => 'IN'],
            ['name'=>'Retour vente','domain'=>'STOCK', 'type' => 'IN'],
            ['name'=>'Achat fournisseur','domain'=>'STOCK', 'type' => 'OUT'],

            ['name'=>'Vente','domain'=>'CASH', 'type' => 'IN'],
            ['name'=>'Encaissement crédit','domain'=>'CASH', 'type' => 'IN'],
            ['name'=>'Remboursement client','domain'=>'CASH', 'type' => 'OUT'],
            ['name'=>'Dépense','domain'=>'CASH', 'type' => 'OUT'],
        ];

        foreach ($motifs as $m) {
            Motif::firstOrCreate($m);
        }
    }
}
