<?php

namespace App\Http\Controllers\Api\Accounting;

use App\Http\Controllers\Controller;
use App\Http\Resources\DataTableResource;
use App\Models\AccountType;
use Illuminate\Http\Request;

class AccountTypeController extends Controller
{
    public function all(Request $request)
    {
        try {
            $accountTypes = AccountType::all();

            return response()->json([
                'status' => true,
                'data' => $accountTypes
            ]);
        } catch (\Throwable $th) {
            return response()->json([
                'status' => false,
                'message' => $th->getMessage()
            ], 500);
        }
    }

    public function show(Request $request)
    {
        try {
            $accountTypes = AccountType::findOrFail($request->id);

            return response()->json([
                'status' => true,
                'data' => $accountTypes
            ]);
        } catch (\Throwable $th) {
            return response()->json([
                'status' => false,
                'message' => $th->getMessage()
            ], 500);
        }
    }

    public function list(Request $request)
    {
        try {
            $accountTypes = AccountType::paginate($request->limit);
            $accountTypes = DataTableResource::collection($accountTypes)->response()->getData(true);

            return response()->json([
                'status' => true,
                'data' => $accountTypes
            ]);
        } catch (\Throwable $th) {
            return response()->json([
                'status' => false,
                'message' => $th->getMessage()
            ], 500);
        }
    }

    public function store(Request $request)
    {
        try {
            AccountType::create($request->all());

            return response()->json([
                'status' => true,
                'message' => "Successfully created account types"
            ]);
        } catch (\Throwable $th) {
            return response()->json([
                'status' => false,
                'message' => $th->getMessage()
            ], 500);
        }
    }

    public function update(Request $request)
    {
        try {
            $accountType = AccountType::findOrFail($request->id);
            $accountType->name_kh = $request->name_kh;
            $accountType->name_en = $request->name_en;
            $accountType->save();

            return response()->json([
                'status' => true,
                'message' => "Successfully updated account types"
            ]);
        } catch (\Throwable $th) {
            return response()->json([
                'status' => false,
                'message' => $th->getMessage()
            ], 500);
        }
    }

    public function delete(Request $request)
    {
        try {
            AccountType::findOrFail($request->id)->delete();

            return response()->json([
                'status' => true,
                'message' => "Successfully deleted account types"
            ]);
        } catch (\Throwable $th) {
            return response()->json([
                'status' => false,
                'message' => $th->getMessage()
            ], 500);
        }
    }

    public function disable(Request $request) {}
}
