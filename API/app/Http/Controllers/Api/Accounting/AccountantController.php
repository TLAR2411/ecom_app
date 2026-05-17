<?php

namespace App\Http\Controllers\Api\Accounting;

use App\Http\Controllers\Controller;
use App\Http\Resources\DataTableResource;
use App\Models\Accountant;
use Illuminate\Http\Request;

class AccountantController extends Controller
{
    public function all(Request $request)
    {
        try {
            $accountants = Accountant::query()
                ->where('is_active', true)->get();

            return response()->json([
                'status' => true,
                'data' => $accountants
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
            $accountants = Accountant::findOrFail($request->id);

            return response()->json([
                'status' => true,
                'data' => $accountants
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
            $accountants = Accountant::paginate($request->limit);
            $accountants = DataTableResource::collection($accountants)->response()->getData(true);

            return response()->json([
                'status' => true,
                'data' => $accountants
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
            Accountant::create($request->all());

            return response()->json([
                'status' => true,
                'message' => "Successfully created accountant"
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
            $accountType = Accountant::findOrFail($request->id);
            $accountType->name_kh = $request->name_kh;
            $accountType->name_en = $request->name_en;
            $accountType->save();

            return response()->json([
                'status' => true,
                'message' => "Successfully updated accountant"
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
            Accountant::findOrFail($request->id)->delete();

            return response()->json([
                'status' => true,
                'message' => "Successfully deleted accountant"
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
