<?php

namespace App\Models;

use App\Traits\TracksUserActions;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class Sale extends Model
{
    use TracksUserActions;

    protected $fillable = [
        'code',
        'branch_id',
        'customer_id',
        'sale_date',
        'sub_total_amount',
        'discount_amount',
        'tax_amount',
        'grand_total_amount',
        'paid_amount',
        'reference',
        'status',
        'class_id'
    ];

    protected $casts = [
        'grand_total_amount' => 'float',
        'paid_amount' => 'float',
        'sub_total_amount' => 'float',
    ];

    #[Scope]
    public function whereBranch($query, string $branchId)
    {
        $query->when($branchId != "*", function ($query) use ($branchId) {
            return $query->where('sales.branch_id', $branchId);
        })
            ->when($branchId == "*" && Auth::user()->manage_branch == 2, function ($query) use ($branchId) {
                return $query->join("user_branches as ub", 'ub.branch_id', 'sales.branch_id')
                    ->where('ub.user_id', Auth::id());
            });
    }

    #[Scope]
    public function filter($query, array $filters)
    {
        $query->when(!empty($filters['customer_id']), function ($query) use ($filters) {
            return $query->where("customer_id", $filters['customer_id']);
        })->when(!empty($filters['status']), function ($query) use ($filters) {
            return $query->where("status", $filters['status']);
        });
    }

    public function branch(){
        return $this->belongsTo(Branch::class);
    }
    public function currency()
    {
        return $this->belongsTo(Currency::class);
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function saleDetails()
    {
        return $this->hasMany(SaleDetail::class);
    }

    public function salePayments()
    {
        return $this->hasMany(SalePayment::class);
    }

}
