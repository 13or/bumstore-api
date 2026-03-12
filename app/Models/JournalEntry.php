<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class JournalEntry extends Model
{
    protected $fillable = ['entry_date','reference','description','currency_id','created_by'];
    protected $casts = ['entry_date' => 'date'];

    public function lines()
    {
        return $this->hasMany(JournalLine::class);
    }

    public function currency()
    {
        return $this->belongsTo(Currency::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
