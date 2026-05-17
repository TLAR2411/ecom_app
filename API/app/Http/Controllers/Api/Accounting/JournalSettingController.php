<?php

namespace App\Http\Controllers\Api\Accounting;

use App\Http\Controllers\Controller;
use App\Http\Resources\DataTableResource;
use App\Models\JournalSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;

class JournalSettingController extends Controller
{
    public function all(Request $request)
    {

        try {
            $journalSettings = JournalSetting::all();

            return response()->json([
                'status' => true,
                'data' => $journalSettings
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
            $journalSettings = JournalSetting::findOrFail($request->id);

            return response()->json([
                'status' => true,
                'data' => $journalSettings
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
            JournalSetting::query()
                ->findOrFail($request->id)
                ->update([
                    'value' => $request->value
                ]);

            Artisan::call('cache:clear');
            return response()->json([
                'status' => true,
                'message' => "Successful update Journal Setting!",
            ]);
        } catch (\Throwable $th) {
            return response()->json([
                'status' => false,
                'message' => $th->getMessage()
            ], 500);
        }
    }
}
