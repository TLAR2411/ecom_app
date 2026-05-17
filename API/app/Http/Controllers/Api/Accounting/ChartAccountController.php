<?php

namespace App\Http\Controllers\Api\Accounting;

use App\Http\Controllers\Controller;
use App\Http\Resources\DataTableResource;
use App\Models\ChartAccount;
use Illuminate\Http\Request;

class ChartAccountController extends Controller
{
    public function all(Request $request)
    {
        try {
            $chartAccounts = ChartAccount::orderBy('code')->get();
            $result['data'] = $chartAccounts;

            return response()->json([
                'status' => true,
                'data' => $chartAccounts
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
            $chartAccounts = ChartAccount::findOrFail($request->id);

            return response()->json([
                'status' => true,
                'data' => $chartAccounts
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
            $chartAccounts = ChartAccount::query()
                ->with(['accountType', 'parentGroup'])
                ->filter($request->filter)
                ->orderBy('account_type_id')
                ->orderBy('code')
                ->paginate($request->limit);
            $chartAccounts = DataTableResource::collection($chartAccounts)->response()->getData(true);

            return response()->json([
                'status' => true,
                'data' => $chartAccounts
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
            ChartAccount::create($request->all());

            return response()->json([
                'status' => true,
                'message' => "Successfully created chart account!"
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
            $chartAccount = ChartAccount::findOrFail($request->id);
            $chartAccount->name_kh = $request->name_kh;
            $chartAccount->name_en = $request->name_en;
            $chartAccount->code = $request->code;
            $chartAccount->account_type_id = $request->account_type_id;
            $chartAccount->save();

            return response()->json([
                'status' => true,
                'message' => "Successfully updated chart account!"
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
            ChartAccount::findOrFail($request->id)->delete();

            return response()->json([
                'status' => true,
                'message' => "Successfully delete chart account!"
            ]);
        } catch (\Throwable $th) {
            return response()->json([
                'status' => false,
                'message' => $th->getMessage()
            ], 500);
        }
    }

    public function disable(Request $request)
    {
        try {
            $chartAccount = ChartAccount::findOrFail($request->id);
            $chartAccount->is_active = $chartAccount->is_active == true ? false : true;
            $chartAccount->save();

            return response()->json([
                'status' => true,
                'message' => "Successfully change active chart account!"
            ]);
        } catch (\Throwable $th) {
            return response()->json([
                'status' => false,
                'message' => $th->getMessage()
            ], 500);
        }
    }
}
