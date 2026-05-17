<?php

namespace App\Http\Controllers\Api\Stock;

use App\Http\Controllers\Controller;
use App\Models\ProductSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;

class ProductSettingController extends Controller
{
    public function all(Request $request)
    {
        try {
            $data = ProductSetting::all();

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
            $data = ProductSetting::findOrFail($request->id);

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
            ProductSetting::query()
                ->findOrFail($request->id)
                ->update([
                    'value' => $request->value
                ]);

            Artisan::call('cache:clear');
            return response()->json([
                'status' => true,
                'message' => "Successful update Product Setting!",
            ]);
        } catch (\Throwable $th) {
            return response()->json([
                'status' => false,
                'message' => $th->getMessage()
            ]);
        }
    }
}
