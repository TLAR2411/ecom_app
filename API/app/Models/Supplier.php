<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use phpseclib3\Math\PrimeField\Integer;

class Supplier extends Model
{
    protected $fillable = [
        'code',
        'name_kh',
        'name_en',
        'branch_id',
        'supplier_type_id',
        'contact',
        'village_code',
        'register_date'
    ];

    #[Scope]
    public function whereBranch($query, string $branchId)
    {
        $query->when($branchId != "*", function ($query) use ($branchId) {
            return $query->where('suppliers.branch_id', $branchId);
        })
            ->when($branchId == "*" && Auth::user()->manage_branch == 2, function ($query) use ($branchId) {
                return $query->join("user_branches as ub", 'ub.branch_id', 'suppliers.branch_id')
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

    public function supplierType()
    {
        return $this->belongsTo(SupplierType::class);
    }

    public function village()
    {
        return $this->belongsTo(Village::class, 'village_code', 'code');
    }

    public function price()
    {
        return $this->hasMany(SupplierPrice::class, 'supplier_id');
    }

}
