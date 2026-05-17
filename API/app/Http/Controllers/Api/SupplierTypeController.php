<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SupplierType;
use Illuminate\Http\Request;

class SupplierTypeController extends Controller
{
    public function all(Request $request)
    {
        try {
            $data = SupplierType::all();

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
}
