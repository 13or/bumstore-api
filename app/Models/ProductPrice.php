<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductPrice extends Model
{
    protected $fillable = [
        'product_id',
        'point_of_sale_id',
        'depot_id',
        'currency_id',
        'unit_id',
        'price',
        'is_active',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function pointOfSale()
    {
        return $this->belongsTo(PointOfSale::class);
    }

    public function depot()
    {
        return $this->belongsTo(Depot::class);
    }

    public function currency()
    {
        return $this->belongsTo(Currency::class);
    }

    public function unit()
    {
        return $this->belongsTo(Unit::class);
    }
}
