<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ClosedDay extends Model
{
    protected $table = 'closed_days';
    protected $fillable = [
        'date',
        'is_active',
        'description',
        'is_public_holiday',
    ];
}
