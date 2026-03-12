<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Unit extends Model
{
    protected $fillable = ['name','symbol','is_active'];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function productPrices()
    {
        return $this->hasMany(ProductPrice::class);
    }
}
