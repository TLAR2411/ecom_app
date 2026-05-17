<?php

namespace App\Http\Controllers\Api;

use Illuminate\Http\Request;
use App\Models\CustomerPrice;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Http\Controllers\Controller;

class CustomerPriceController extends Controller
{
    public function all(Request $request)
    {
        try {
            $data = CustomerPrice::all();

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
            $data = CustomerPrice::query()
                ->where('customer_id', $request->id)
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
        DB::beginTransaction();
        try {
            $insert = $request->transactions;
            // Ensure transactions is an array
            if (!is_array($insert)) {
                return response()->json([
                    'status' => 400,
                    'message' => 'Invalid transactions data'
                ], 400);
            }

            $ids = collect($insert)
                ->filter(function ($item) {
                    return is_array($item) && isset($item['id']) && !is_null($item['id']);
                })
                ->pluck('id')
                ->toArray();

            CustomerPrice::whereNotIn('id', $ids)
                ->where('customer_id', $request->id)
                ->delete();

            foreach ($insert as $item) {
                // Skip if not a proper array
                if (!is_array($item)) continue;

                if (!isset($item['product_id']) || !isset($item['sale_price'])) {
                    continue;
                }

                if ($item['sale_price'] > 0) {
                    CustomerPrice::updateOrCreate([
                        'id' => $item['id'] ?? null, // allow null if missing
                    ], [
                        'customer_id' => $request->id,
                        'product_id' => $item['product_id'],
                        'sale_price' => $item['sale_price'],
                    ]);
                }
            }

            DB::commit();
            return response()->json([
                'status' => true,
                'message' => "Successfully updated product price"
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
