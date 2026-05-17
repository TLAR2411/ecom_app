<?php

namespace App\Models;

use App\Traits\TracksUserActions;
use Illuminate\Database\Eloquent\Model;

class PurchasePayment extends Model
{
    use TracksUserActions;

    protected $fillable = [
        'code',
        'branch_id',
        'purchase_id',
        'supplier_id',
        'payment_date',
        'payment_amount',
        'payment_method',
        'status',
        'is_canceled',
        'description',
        'reference'
    ];

    protected $casts = [
        'payment_amount' => 'float'
    ];
}
