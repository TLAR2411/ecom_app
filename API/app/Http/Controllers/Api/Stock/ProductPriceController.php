<?php

namespace App\Http\Controllers\Api\Stock;

use App\Http\Controllers\Controller;
use App\Models\ProductPrice;
use Illuminate\Http\Request;

class ProductPriceController extends Controller
{
    public function all(Request $request)
    {
        try {
            $data = ProductPrice::query()
                ->with([
                    'branch',
                    'product'
                ])
                ->when($this->getBranch() != "*", function ($query) use ($request) {
                    return $query->where('branch_id', $this->getBranch());
                })
                ->where('is_active', true)
                ->orderBy('product_id')
                ->orderBy('branch_id')
                ->get();

            return response()->json([
                'status' => true,
                'data' => $data
            ]);
        } catch (\Throwable $th) {
            return response()->json([
                'status' => false,
                'message' => $th->getMessage()
            ]);
        }
    }

    public function allByQuantity(Request $request)
    {
        try {
            $data = ProductPrice::query()
                ->with([
                    'branch',
                    'product'
                ])
                ->when($this->getBranch() != "*", function ($query) use ($request) {
                    return $query->where('branch_id', $this->getBranch());
                })
                ->where('quantity', '>', 0)
                ->where('is_active', true)
                ->orderBy('product_id')
                ->orderBy('branch_id')
                ->get();

            return response()->json([
                'status' => true,
                'data' => $data
            ]);
        } catch (\Throwable $th) {
            return response()->json([
                'status' => false,
                'message' => $th->getMessage()
            ]);
        }
    }

    public function update(Request $request)
    {
        try {
            $transactions = $request->transactions;
            $ids = collect($request->transactions)->pluck('id')->filter()->toArray();

            if (count($ids) > 0) {
                ProductPrice::whereNotIn('id', $ids)
                    ->when($this->getBranch() != "*", function ($query) use ($request) {
                        $query->where('branch_id', $this->getBranch());
                    })
                    ->where('average_price', 0)
                    ->delete();
            }

            foreach ($transactions as $item) {
                if ($item['product_id']) {
                    ProductPrice::query()
                        ->updateOrCreate([
                            'id' => $item['id']
                        ], [
                            'branch_id' => $item['branch_id'],
                            'product_id' => $item['product_id'],
                            'purchase_price' => $item['purchase_price'],
                            'sale_price' => $item['sale_price'],
                        ]);
                }
            }

            return response()->json([
                'status' => true,
                'message' => 'Successful create product price'
            ]);
        } catch (\Throwable $th) {
            return response()->json([
                'status' => false,
                'message' => $th->getMessage()
            ]);
        }
    }
}
