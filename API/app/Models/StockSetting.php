<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StockSetting extends Model
{
    protected $fillable = [
        'value',
        'key',
        'name'
    ];
}
