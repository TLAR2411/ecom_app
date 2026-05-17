<?php

namespace App\Http\Controllers\Api\Stock;

use App\Http\Controllers\Controller;
use App\Models\StockSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;

class StockSettingController extends Controller
{
    public function all(Request $request)
    {
        try {
            $data = StockSetting::all();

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
            $data = StockSetting::findOrFail($request->id);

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
            StockSetting::query()
                ->findOrFail($request->id)
                ->update([
                    'value' => $request->value
                ]);

            Artisan::call('cache:clear');
            return response()->json([
                'status' => true,
                'message' => "Successful update Stock Setting!",
            ]);
        } catch (\Throwable $th) {
            return response()->json([
                'status' => false,
                'message' => $th->getMessage()
            ]);
        }
    }
}
