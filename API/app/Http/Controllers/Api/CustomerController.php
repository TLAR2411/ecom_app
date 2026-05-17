<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\DataTableResource;
use App\Models\Customer;
use Carbon\Carbon;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    public function all(Request $request)
    {
        try {
            $customers = Customer::query()
                ->whereBranch($this->getBranch())
                ->where('customers.is_active', true)
                ->get();

            return response()->json([
                'status' => true,
                'data' => $customers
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
            $customers = Customer::query()
                ->with([
                    'branch',
                    'customerType',
                    'price'
                ])
                ->findOrFail($request->id);

            return response()->json([
                'status' => true,
                'data' => $customers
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
            $customers = Customer::query()
                ->whereBranch($this->getBranch())
                ->paginate($request->limit);

            $customers = DataTableResource::collection($customers)->response()->getData(true);

            return response()->json([
                'status' => true,
                'data' => $customers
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
            Customer::create([
                'branch_id' => $this->getBranch(),
                'name_kh' => $request->name_kh,
                'name_en' => $request->name_en,
                'contact' => $request->contact,
                'register_date' => Carbon::parse($request->register_date)->format('Y-m-d'),
                'customer_type_id' => $request->customer_type_id,
                'village_code' => $request->village_code,
            ]);

            return response()->json([
                'status' => true,
                'message' => "Successfully created customer!"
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
            Customer::query()
                ->findOrFail($request->id)
                ->update([
                    'name_kh' => $request->name_kh,
                    'name_en' => $request->name_en,
                    'contact' => $request->contact,
                    'register_date' => Carbon::parse($request->register_date)->format('Y-m-d'),
                    'customer_type_id' => $request->customer_type_id,
                    'village_code' => $request->village_code,
                ]);

            return response()->json([
                'status' => true,
                'message' => "Successfully updated customer!"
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
            Customer::findOrFail($request->id)->delete();

            return response()->json([
                'status' => true,
                'message' => "Successfully deleted customer!"
            ]);
        } catch (\Throwable $th) {
            return response()->json([
                'status' => false,
                'message' => $th->getMessage()
            ]);
        }
    }
}
