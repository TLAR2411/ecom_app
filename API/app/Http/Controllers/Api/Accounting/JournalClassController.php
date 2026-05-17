<?php

namespace App\Http\Controllers\Api\Accounting;

use App\Http\Controllers\Controller;
use App\Http\Resources\DataTableResource;
use App\Models\JournalClass;
use Illuminate\Http\Request;

class JournalClassController extends Controller
{
    public function all(Request $request)
    {
        $result['status'] = 200;
        try {
            $journalClasses = JournalClass::query()
                ->where('is_active', true)->get();
            $result['data'] = $journalClasses;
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
            $journalClasses = JournalClass::findOrFail($request->id);
            $result['data'] = $journalClasses;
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
            $journalClasses = JournalClass::paginate($request->limit);
            $journalClasses = DataTableResource::collection($journalClasses)->response()->getData(true);
            $result['data'] = $journalClasses;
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
            JournalClass::create($request->all());
            $result['message'] = "Successfully created class";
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
            $chartAccount = JournalClass::findOrFail($request->id);
            $chartAccount->name_kh = $request->name_kh;
            $chartAccount->name_en = $request->name_en;
            $chartAccount->save();
            $result['message'] = "Successfully updated class";
        } catch (\Throwable $th) {
            $result['status'] = 500;
            $result['message'] = $th->getMessage();
        }
        return response()->json($result);
    }

    public function delete(Request $request) {}

    public function disable(Request $request) {}
}
