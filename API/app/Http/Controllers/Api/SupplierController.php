<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\DataTableResource;
use App\Models\Supplier;
use Carbon\Carbon;
use Illuminate\Http\Request;

class SupplierController extends Controller
{
    public function all(Request $request)
    {
        try {
            $suppliers = Supplier::query()
                ->whereBranch($this->getBranch())
                ->where('suppliers.is_active', true)
                ->get();

            return response()->json([
                'status' => true,
                'data' => $suppliers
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
            $suppliers = Supplier::query()
                ->with([
                    'branch',
                    'supplierType',
                    'price',
                    'village'
                ])
                ->findOrFail($request->id);

            return response()->json([
                'status' => true,
                'data' => $suppliers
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
            $suppliers = Supplier::query()
                ->filter($request->filter)
                ->whereBranch($this->getBranch())
                ->paginate($request->limit);
            $suppliers = DataTableResource::collection($suppliers)->response()->getData(true);

            return response()->json([
                'status' => true,
                'data' => $suppliers
            ]);
        } catch (\Throwable $th) {
            return response()->json([
                'status' => false,
                'message' => $th->getMessage()
            ]);
        }
    }

    public function store(Request $request)
    {
        try {
            Supplier::create([
                'branch_id' => $this->getBranch(),
                'name_kh' => $request->name_kh,
                'name_en' => $request->name_en,
                'contact' => $request->contact,
                'register_date' => Carbon::parse($request->register_date)->format('Y-m-d'),
                'supplier_type_id' => $request->supplier_type_id,
                'village_code' => $request->village_code,
            ]);

            return response()->json([
                'status' => true,
                'message' => "Successfully created supplier!"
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
            Supplier::query()
                ->findOrFail($request->id)
                ->update([
                    'name_kh' => $request->name_kh,
                    'name_en' => $request->name_en,
                    'contact' => $request->contact,
                    'register_date' => Carbon::parse($request->register_date)->format('Y-m-d'),
                    'supplier_type_id' => $request->supplier_type_id,
                    'village_code' => $request->village_code,
                ]);

            return response()->json([
                'status' => true,
                'message' => "Successfully updated supplier!"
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
        try {
            Supplier::findOrFail($request->id)->delete();

            return response()->json([
                'status' => true,
                'message' => "Successfully deleted supplier!"
            ]);
        } catch (\Throwable $th) {
            return response()->json([
                'status' => false,
                'message' => $th->getMessage()
            ]);
        }
    }
}
