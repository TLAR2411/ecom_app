<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Identity extends Model
{
    protected $table = 'identities';
    protected $fillable = [
        'name_kh',
        'name_en',
    ];
}
