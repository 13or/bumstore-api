<?php

// database/seeders/AccountingAccountMapSeeder.php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\AccountingAccountMap;
use App\Models\LedgerAccount;

class AccountingAccountMapSeeder extends Seeder
{
    public function run(): void
    {
        $maps = [
            'cash_general'  => '101',
            'cash_pos'      => '101POS',
            'sales_revenue' => '701',
            'ap_supplier'   => '401',
        ];

        foreach ($maps as $key => $code) {
            $account = LedgerAccount::where('code', $code)->first();

            if ($account) {
                AccountingAccountMap::updateOrCreate(
                    ['key' => $key],
                    ['ledger_account_id' => $account->id]
                );
            }
        }
    }
}
