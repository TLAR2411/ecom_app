<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\DataTableResource;
use App\Models\ClosedDay;
use Carbon\Carbon;
use Illuminate\Http\Request;

class ClosedDayController extends Controller
{
    public function all(Request $request)
    {
        try {
            $closedDays = ClosedDay::query()
                ->where('is_active', true)->get();

            return response()->json([
                'status' => true,
                'data' => $closedDays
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
            $closedDays = ClosedDay::findOrFail($request->id);

            return response()->json([
                'status' => true,
                'data' => $closedDays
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
            $closedDays = ClosedDay::orderByDesc("date")->paginate($request->limit);
            $closedDays = DataTableResource::collection($closedDays)->response()->getData(true);

            return response()->json([
                'status' => true,
                'data' => $closedDays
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
            ClosedDay::create($request->all());

            return response()->json([
                'status' => true,
                'message' => "Successful Created Closed Day"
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
            $closedDay = ClosedDay::findOrFail($request->id);
            $closedDay->date = Carbon::parse($request->date);
            $closedDay->is_public_holiday = $request->is_public_holiday;
            $closedDay->description = $request->description;
            $closedDay->save();

            return response()->json([
                'status' => true,
                'message' => "Successful Updated Closed Day"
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
            ClosedDay::findOrFail($request->id)->delete();

            return response()->json([
                'status' => true,
                'message' => "Successful Deleted Closed Day"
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
            $closedDay = ClosedDay::findOrFail($request->id);
            $closedDay->is_active = $closedDay->is_active == true ? false : true;
            $closedDay->save();

            return response()->json([
                'status' => true,
                'message' => "Successful Change Active Closed Day"
            ]);
        } catch (\Throwable $th) {
            return response()->json([
                'status' => false,
                'message' => $th->getMessage()
            ], 500);
        }
    }
}
