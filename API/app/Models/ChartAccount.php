<?php

namespace App\Models;

use GuzzleHttp\Psr7\Request;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Model;

class ChartAccount extends Model
{
    protected $fillable = [
        'name_kh',
        'name_en',
        'code',
        'account_type_id',
        'group',
        'sub_group',
        'is_active'
    ];
    protected $hidden = [
        'created_at',
        'updated_at',
        'deleted_at',
        'created_by',
        'updated_by',
        'deleted_by'
    ];
    #[Scope]
    public function filter($query, array $filters)
    {
        $query->when(!empty($filters['search']), function ($query) use ($filters) {
            return $query->where(function ($q) use ($filters) {
                $searchTerm = '%' . trim($filters['search']) . '%';
                return $q->where('name_kh', 'like', $searchTerm)
                    ->orWhere('code', 'like', $searchTerm)
                    ->orWhere('name_en', 'like', $searchTerm);
            });
        })->when(!empty($filters['account_type_id']), function ($query) use ($filters) {
            return $query->where('account_type_id', $filters['account_type_id']);
        });

    }

    public function accountType()
    {
        return $this->belongsTo(AccountType::class, 'account_type_id', 'id');
    }

    public function parentGroup()
    {
        return $this->belongsTo(ChartAccount::class, 'group', 'code');
    }
}
