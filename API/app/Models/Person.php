<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Person extends Model
{
    protected $table = "people";
    protected $fillable = [
        'name_kh',
        'name_en',
        'is_active',
        'branch_id'
    ];
}
