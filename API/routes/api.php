<?php

use App\Http\Controllers\Api\Auth\AuthController;
use App\Http\Controllers\Api\CacheController;
use App\Http\Controllers\Api\LogViewerController;
use Illuminate\Support\Facades\Route;


Route::group(['prefix' => '/web'], function () {
    Route::post('login', [AuthController::class, "login"]);
    Route::post("refresh", [AuthController::class, "refresh"]);
    Route::get('/img', [\App\Http\Controllers\ImageController::class, 'resize']);

    Route::group(['middleware' => ['auth:api']], function () {
        Route::get("fake-request", function () {
            return response()->json([
                'status' => true,
                'message' => 'Successful Check Attendance Request'
            ]);
        });

        Route::get('bootstrap', [AuthController::class, "bootstrap"]);
        Route::post("change-user", [AuthController::class, "changeUser"]);
        Route::post("logout", [AuthController::class, "logout"]);

        Route::post("log-viewer-list", [LogViewerController::class, "list"]);

        Route::post("cache-clear", [CacheController::class, "clear"]);

        include 'modules/accounting.route.php';
        include 'modules/address.route.php';
        include 'modules/admin.route.php';
        include 'modules/pos.route.php';
        include 'modules/stock.route.php';
    });
});
