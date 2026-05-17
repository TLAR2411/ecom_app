<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PurchaseDetail extends Model
{
    protected $fillable = [
        'purchase_id',
        'product_id',
        'create_unit_id',
        'create_unit_price',
        'create_quantity',
        'unit_id',
        'unit_price',
        'quantity',
        'sub_total_amount',
        'discount_rate',
        'discount_amount',
        'tax_rate',
        'tax_amount',
        'grand_total_amount',
        'paid_amount',
        'reference'
    ];

    protected $casts = [
        'create_unit_price' => 'float',
        'create_quantity' => 'float',
        'unit_price' => 'float',
        'quantity' => 'float',
        'sub_total_amount' => 'float',
        'grand_total_amount' => 'float'
    ];

    public function currency()
    {
        return $this->belongsTo(Currency::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function unit()
    {
        return $this->belongsTo(Unit::class);
    }
}
