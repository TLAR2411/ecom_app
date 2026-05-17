<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CustomerPrice extends Model
{
    protected $fillable = [
        'customer_id',
        'product_id',
        'currency_id',
        'sale_price'
    ];

    protected $casts = [
        'sale_price' => 'float'
    ];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function currency()
    {
        return $this->belongsTo(Currency::class);
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

}
