<?php

namespace App\Http\Controllers\Api\Documents;

use App\Http\Controllers\Controller;
use App\Http\Resources\DataTableResource;
use App\Models\Collateral;
use Illuminate\Http\Request;

class CollateralController extends Controller
{
    public function all(Request $request)
    {
    }

    public function show(Request $request)
    {
        $result['status'] = 200;
        try {
            $collateral = Collateral::findOrFail($request->id);
            $result['data'] = $collateral;
        } catch (\Throwable $th) {
            $result['status'] = 500;
            $result['message'] = $th->getMessage();
        }
        return response()->json($result);
    }

    public function list(Request $request)
    {
        $result['status'] = 200;
        try {
            $identities = Collateral::paginate($request->limit);
            $identities = DataTableResource::collection($identities)->response()->getData(true);
            $result['data'] = $identities;
        } catch (\Throwable $th) {
            $result['status'] = 500;
            $result['message'] = $th->getMessage();
        }
        return response()->json($result);
    }

    public function store(Request $request)
    {
        $result['status'] = 200;
        try {
            Collateral::create($request->all());
            $result['message'] = "Successfully created collateral";
        } catch (\Throwable $th) {
            $result['status'] = 500;
            $result['message'] = $th->getMessage();
        }
        return response()->json($result);
    }

    public function update(Request $request)
    {
        $result['status'] = 200;
        try {
            $collateral = Collateral::findOrFail($request->id);
            $collateral->name_kh = $request->input('name_kh');
            $collateral->name_en = $request->input('name_en');
            $collateral->save();
            $result['message'] = "Successfully updated collateral";
        } catch (\Throwable $th) {
            $result['status'] = 500;
            $result['message'] = $th->getMessage();
        }
        return response()->json($result);
    }

    public function delete(Request $request)
    {
    }

    public function disable(Request $request)
    {
    }
}
