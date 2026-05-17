<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SupplierPrice;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class SupplierPriceController extends Controller
{
    public function all(Request $request)
    {
        try {
            $data = SupplierPrice::all();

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
            $data = SupplierPrice::query()
                ->where('supplier_id', $request->id)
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

            SupplierPrice::whereNotIn('id', $ids)
                ->where('supplier_id', $request->id)
                ->delete();

            Log::info('test', [
                'ids' => $ids,
                'supplier_id' => $request->id
            ]);

            foreach ($insert as $item) {
                // Skip if not a proper array
                if (!is_array($item)) continue;

                if (!isset($item['product_id']) || !isset($item['purchase_price'])) {
                    continue;
                }

                if ($item['purchase_price'] > 0) {
                    SupplierPrice::updateOrCreate([
                        'id' => $item['id'] ?? null, // allow null if missing
                    ], [
                        'supplier_id' => $request->id,
                        'product_id' => $item['product_id'],
                        'purchase_price' => $item['purchase_price'],
                    ]);
                }
            }

            return response()->json([
                'status' => true,
                'message' => "Successfully updated product price"
            ]);
        } catch (\Throwable $th) {
            return response()->json([
                'status' => false,
                'message' => $th->getMessage()
            ]);
        }
    }
}
