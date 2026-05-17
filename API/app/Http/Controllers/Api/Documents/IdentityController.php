<?php

namespace App\Http\Controllers\Api\Documents;

use App\Http\Controllers\Controller;
use App\Http\Resources\DataTableResource;
use App\Models\Identity;
use Illuminate\Http\Request;

class IdentityController extends Controller
{
    public function all(Request $request)
    {
    }

    public function show(Request $request)
    {
        $result['status'] = 200;
        try {
            $identity = Identity::findOrFail($request->id);
            $result['data'] = $identity;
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
            $identities = Identity::paginate($request->limit);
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
            Identity::create($request->all());
            $result['message'] = "Successfully created identity";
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
            $identity = Identity::findOrFail($request->id);
            $identity->name_kh = $request->input('name_kh');
            $identity->name_en = $request->input('name_en');
            $identity->save();
            $result['message'] = "Successfully updated identity";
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
