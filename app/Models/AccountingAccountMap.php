<?php

namespace App\Models;

// app/Models/AccountingAccountMap.php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AccountingAccountMap extends Model
{
    protected $fillable = [
        'key',
        'ledger_account_id',
    ];

    public function account()
    {
        return $this->belongsTo(LedgerAccount::class, 'ledger_account_id');
    }
}
