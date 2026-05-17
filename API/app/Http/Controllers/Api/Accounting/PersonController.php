<?php

namespace App\Http\Controllers\Api\Accounting;

use App\Http\Controllers\Controller;
use App\Http\Resources\DataTableResource;
use App\Models\Person;
use Illuminate\Http\Request;

class PersonController extends Controller
{
    public function all(Request $request)
    {
        $result['status'] = 200;
        try {
            $person = Person::query()
                ->where('is_active', true)->get();
            $result['data'] = $person;
        } catch (\Throwable $th) {
            $result['status'] = 500;
            $result['message'] = $th->getMessage();
        }
        return response()->json($result);
    }

    public function show(Request $request)
    {
        $result['status'] = 200;
        try {
            $person = Person::findOrFail($request->id);
            $result['data'] = $person;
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
            $person = Person::paginate($request->limit);
            $person = DataTableResource::collection($person)->response()->getData(true);
            $result['data'] = $person;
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
            Person::create($request->all());
            $result['message'] = "Successfully created person";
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
            $accountType = Person::findOrFail($request->id);
            $accountType->name_kh = $request->name_kh;
            $accountType->name_en = $request->name_en;
            $accountType->save();
            $result['message'] = "Successfully updated person";
        } catch (\Throwable $th) {
            $result['status'] = 500;
            $result['message'] = $th->getMessage();
        }
        return response()->json($result);
    }

    public function delete(Request $request)
    {
        $result['status'] = 200;
        try {
            Person::findOrFail($request->id)->delete();
            $result['message'] = "Successfully deleted person";
        } catch (\Throwable $th) {
            $result['status'] = 500;
            $result['message'] = $th->getMessage();
        }
        return response()->json($result);
    }

    public function disable(Request $request)
    {
        try {
            $person = Person::findOrFail($request->id);
            $person->is_active = $person->is_active == true ? false : true;
            $person->save();

            return response()->json([
                'status' => true,
                'message' => $person->is_active == 1 ? "Successfully open person!" : "Successfully disable person!"
            ]);
        } catch (\Throwable $th) {
            return response()->json([
                'status' => false,
                'message' => $th->getMessage()
            ], 500);
        }
    }
}
