<?php

namespace App\Models;

use App\Traits\TracksUserActions;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class Purchase extends Model
{
    use TracksUserActions;

    protected $fillable = [
        'code',
        'branch_id',
        'supplier_id',
        'purchase_date',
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
            return $query->where('purchases.branch_id', $branchId);
        })
            ->when($branchId == "*" && Auth::user()->manage_branch == 2, function ($query) use ($branchId) {
                return $query->join("user_branches as ub", 'ub.branch_id', 'purchases.branch_id')
                    ->where('ub.user_id', Auth::id());
            });
    }

    #[Scope]
    public function filter($query, array $filters)
    {
        $query->when(!empty($filters['supplier_id']), function ($query) use ($filters) {
            return $query->where("supplier_id", $filters['supplier_id']);
        })->when(!empty($filters['status']), function ($query) use ($filters) {
            return $query->where("status", $filters['status']);
        });
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function currency()
    {
        return $this->belongsTo(Currency::class);
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function purchaseDetails()
    {
        return $this->hasMany(PurchaseDetail::class);
    }

    public function purchasePayments()
    {
        return $this->hasMany(PurchasePayment::class);
    }

}
