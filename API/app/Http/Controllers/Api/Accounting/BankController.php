<?php

namespace App\Http\Controllers\Api\Accounting;

use App\Http\Controllers\Controller;
use App\Models\Bank;
use Illuminate\Http\Request;

class BankController extends Controller
{
    public function all(Request $request)
    {
        try {
            $bank = Bank::query()
                ->where('is_active', true)
                ->get();

            return response()->json([
                'status' => true,
                'data' => $bank
            ]);
        } catch (\Throwable $th) {
            return response()->json([
                'status' => false,
                'message' => $th->getMessage()
            ], 500);
        }
    }
}
