<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Collateral extends Model
{
    protected $table = 'collaterals';
    protected $fillable = [
        'name_kh',
        'name_en',
    ];
}
