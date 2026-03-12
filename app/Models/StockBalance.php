<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StockBalance extends Model
{
    protected $fillable = [
        'product_id',
        'unit_id',
        'depot_id',
        'point_of_sale_id',
        'qty',
        'min_qty',
        'max_qty',
    ];

    protected $casts = [
        'qty' => 'decimal:3',
        'min_qty' => 'decimal:3',
        'max_qty' => 'decimal:3',
    ];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function unit()
    {
        return $this->belongsTo(Unit::class);
    }

    public function depot()
    {
        return $this->belongsTo(Depot::class);
    }

    public function pointOfSale()
    {
        return $this->belongsTo(PointOfSale::class);
    }
}
