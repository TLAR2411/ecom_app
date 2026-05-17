<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class Customer extends Model
{
    protected $fillable = [
        'name_kh',
        'name_en',
        'contact',
        'village_code',
        'branch_id',
        'customer_type_id',
        'register_date'
    ];

    #[Scope]
    public function whereBranch($query, string $branchId)
    {
        $query->when($branchId != "*", function ($query) use ($branchId) {
            return $query->where('customers.branch_id', $branchId);
        })
            ->when($branchId == "*" && Auth::user()->manage_branch == 2, function ($query) use ($branchId) {
                return $query->join("user_branches as ub", 'ub.branch_id', 'customers.branch_id')
                    ->where('ub.user_id', Auth::id());
            });
    }

    #[Scope]
    public function filter($query, array $filters)
    {
        $query->when(!empty($filters['search']), function ($query) use ($filters) {
            return $query->where(function ($q) use ($filters) {
                $searchTerm = '%' . trim($filters['search']) . '%';
                return $q->where('code', 'like', $searchTerm)
                    ->orWhere('name_kh', 'like', $searchTerm)
                    ->orWhere('name_en', 'like', $searchTerm)
                    ->orWhere('contact', 'like', $searchTerm);
            });
        });
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function customerType()
    {
        return $this->belongsTo(CustomerType::class);
    }

    public function village()
    {
        return $this->belongsTo(Village::class, 'village_code', 'code');
    }

    public function price()
    {
        return $this->hasMany(CustomerPrice::class, 'customer_id', 'id');
    }
}
