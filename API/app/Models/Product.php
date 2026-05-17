<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    protected $fillable = [
        'code',
        'category_id',
        'unit_id',
        'name_kh',
        'name_en',
        'image_path',
        'base_purchase_price',
        'base_sale_price',
        'base_discount_rate',
        'base_tax_rate',
        'base_quantity_alert'
    ];

    #[Scope]
    public function filter($query, array $filters)
    {
        $query
            ->when(!empty($filters['search']), function ($query) use ($filters) {
                return $query->where(function ($q) use ($filters) {
                    $searchTerm = '%' . trim($filters['search']) . '%';
                    return $q->where('name_kh', 'like', $searchTerm)
                        ->orWhere('name_en', 'like', $searchTerm)
                        ->orWhere('code', 'like', $searchTerm);
                });
            });
    }

    protected $casts = [
        'base_purchase_price' => 'float',
        'base_sale_price' => 'float',
    ];

    public function productPrice()
    {
        return $this->hasMany(ProductPrice::class);
    }

    public function stocks()
    {
        return $this->hasMany(Stock::class);
    }
}
