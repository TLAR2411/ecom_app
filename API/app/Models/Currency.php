<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Currency extends Model
{
    protected $fillable = [
        'currency_code',
        'name_kh',
        'name_en',
        'symbol',
        'exchange_rate',
        'default',
        'is_active'
    ];

    public function cashDenominationTypes()
    {
        return $this->hasMany(CashDenominationType::class);
    }

    public function cashDenomination()
    {
        return $this->hasMany(CashDenomination::class, 'currency_id', 'id');
    }
}
