<?php

namespace App\Http\Controllers\Api\Stock;

use App\Http\Controllers\Controller;
use App\Http\Requests\Product\StoreProductRequest;
use App\Http\Resources\DataTableResource;
use App\Models\Branch;
use App\Models\Product;
use App\Models\ProductPrice;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProductController extends Controller
{
    public function all(Request $request)
    {
        try {
            $data = Product::query()
                ->where('is_active', true)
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

    public function show(Request $request)
    {
        try {
            $data = Product::query()
                ->findOrFail($request->id);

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

    public function showDetail(Request $request)
    {
        try {
            $data = Product::query()
                ->select([
                    'products.id',
                    'products.code',
                    'products.name_kh',
                    'products.name_en',
                    'products.category_id',
                    'products.unit_id',
                    DB::raw('COALESCE((SUM(pp.sale_price)/ COUNT(pp.sale_price)), 0) as sale_price'),
                    DB::raw('COALESCE((SUM(pp.purchase_price)/ COUNT(pp.purchase_price)), 0) as purchase_price'),
                    DB::raw('COALESCE(SUM(pp.quantity), 0) as quantity'),
                    DB::raw('COALESCE((SUM(pp.average_price)/ COUNT(pp.average_price)), 0) as average_price')
                ])
                ->when($this->getBranch() != "*", function ($query) use ($request) {
                    return $query->where('pp.branch_id', $this->getBranch());
                })
                ->join('product_prices as pp', 'pp.product_id', 'products.id')
                ->where('pp.product_id', $request->id)
                ->where('pp.is_active', true)
                ->groupBy([
                    'products.id',
                    'products.code',
                    'products.name_kh',
                    'products.name_en',
                    'products.category_id',
                    'products.unit_id',
                ])
                ->first();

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

    public function list(Request $request)
    {
        try {
            $data = Product::query()
                ->filter($request->filter)
                ->paginate($request->limit);

            $data = DataTableResource::collection($data)->response()->getData(true);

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

    public function store(StoreProductRequest $request)
    {
        try {
            $product = Product::create($request->all());
            $branches = Branch::query()
                ->where('is_active', true)
                ->get();
            $product->code = str_pad($product->id, 4, '0', STR_PAD_LEFT);
            $product->save();

            foreach ($branches as $branch) {
                ProductPrice::create([
                    'branch_id' => $branch->id,
                    'product_id' => $product->id,
                    'unit_id' => $product->unit_id,
                    'purchase_price' => $product->base_purchase_price,
                    'sale_price' => $product->base_sale_price,
                    'effective_date' => Carbon::now()
                ]);
            }

            return response()->json([
                'status' => true,
                'message' => 'Successful Create Product!'
            ]);
        } catch (\Throwable $th) {
            return response()->json([
                'status' => false,
                'message' => $th->getMessage()
            ]);
        }
    }

    public function update(StoreProductRequest $request)
    {
        try {
            Product::findOrFail($request->id)->update($request->all());

            return response()->json([
                'status' => true,
                'message' => 'Successful Update Product!'
            ]);
        } catch (\Throwable $th) {
            return response()->json([
                'status' => false,
                'message' => $th->getMessage()
            ]);
        }
    }

    public function delete(Request $request)
    {
        DB::beginTransaction();
        try {
            $countProductPrice = ProductPrice::query()
                ->where('product_id', $request->id)
                ->where('average_price', '>', 0)
                ->count();

            if ($countProductPrice > 0) {
                abort(500, "Can't delete product! Related product prices exist.");
            }

            ProductPrice::where('product_id', $request->id)
                ->delete();

            Product::findOrFail($request->id)->delete();

            DB::commit();
            return response()->json([
                'status' => true,
                'message' => "Successful Delete Product!"
            ]);
        } catch (\Throwable $th) {
            DB::rollBack();
            return response()->json([
                'status' => false,
                'message' => $th->getMessage()
            ]);
        }
    }

}
