<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Product extends Model
{
    protected $fillable = [
        'category_id',
        'sku',
        'sku_number',
        'name',
        'description',
        'image_path',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function prices()
    {
        return $this->hasMany(ProductPrice::class);
    }

    public function stockBalances()
    {
        return $this->hasMany(StockBalance::class);
    }


    protected static function booted()
    {
        static::creating(function (Product $p) {
            // SKU auto si vide
            if (empty($p->sku)) {
                $next = DB::transaction(function () {
                    // verrouille pour éviter doublons en concurrence
                    $last = DB::table('products')
                        ->lockForUpdate()
                        ->max('sku_number');

                    return ($last ?? 0) + 1;
                });

                $p->sku_number = $next;
                $p->sku = 'BUM-' . str_pad((string)$next, 4, '0', STR_PAD_LEFT);
            }

            // Image par défaut si vide
            if (empty($p->image_path)) {
                $p->image_path = 'products/default.png';
            }
        });
    }


    protected $appends = ['image_url'];

    public function getImageUrlAttribute()
    {
        return $this->image_path
            ? asset('api/v1/media/' . $this->image_path)
            : asset('api/v1/media/products/default.png');
    }
}
