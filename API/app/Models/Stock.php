<?php

namespace App\Models;

use App\Traits\TracksUserActions;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class Stock extends Model
{
    use TracksUserActions;
    protected $fillable = [
        'code',
        'product_id',
        'branch_id',
        'stock_date',
        'stock_in',
        'stock_out',
        'stock_balance',
        'cost_in_price',
        'cost_out_price',
        'transaction',
        'reference',
        'customer_id',
        'supplier_id',
        'person_id',
        'currency_id',
        'purchase_detail_id',
        'sale_detail_id',
    ];

    #[Scope]
    public function whereBranch($query, string $branchId)
    {
        $query->when($branchId != "*", function ($query) use ($branchId) {
            return $query->where('stocks.branch_id', $branchId);
        })
            ->when($branchId == "*" && Auth::user()->manage_branch == 2, function ($query) use ($branchId) {
                return $query->join("user_branches as ub", 'ub.branch_id', 'stocks.branch_id')
                    ->where('ub.user_id', Auth::id());
            });
    }

    #[Scope]
    public function filter($query, array $filters)
    {
        $query->when(!empty($filters['product_id']), function ($query) use ($filters) {
            return $query->where("product_id", $filters['product_id']);
        });
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function person()
    {
        return $this->belongsTo(Person::class);
    }

    public function currency()
    {
        return $this->belongsTo(Currency::class);
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function product(){
        return $this->belongsTo(Product::class);
    }

}
