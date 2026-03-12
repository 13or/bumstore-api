<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Depot extends Model
{
    protected $fillable = [
        'name',
        'code',
        'address',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function stockBalances()
    {
        return $this->hasMany(StockBalance::class);
    }

    public function purchases()
    {
        return $this->hasMany(Purchase::class);
    }
}
