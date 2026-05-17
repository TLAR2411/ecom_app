<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SupplierPrice extends Model
{
    protected $fillable = [
        'supplier_id',
        'product_id',
        'purchase_price',
    ];

    protected $casts = [
        'purchase_price' => 'float'
    ];
}
