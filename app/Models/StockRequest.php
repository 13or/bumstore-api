<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StockRequest extends Model
{
    use HasFactory;

    protected $fillable = [
        'number',
        'point_of_sale_id',
        'depot_id',
        'status', // PENDING, APPROVED, REJECTED, DELIVERED
        'requested_by',
        'approved_by',
        'note',
        'requested_at',
        'approved_at',
    ];

    protected $casts = [
        'requested_at' => 'datetime',
        'approved_at' => 'datetime',
    ];

    /* ================= Relations ================= */

    public function lines()
    {
        return $this->hasMany(StockRequestLine::class);
    }

    public function pointOfSale()
    {
        return $this->belongsTo(PointOfSale::class, 'point_of_sale_id');
    }

    public function depot()
    {
        return $this->belongsTo(Depot::class, 'depot_id');
    }

    public function requester()
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
