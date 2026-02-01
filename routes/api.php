<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\ParkingApiController;

Route::get('/parking/set', [ParkingApiController::class, 'set']);
Route::get('/parking/status', [ParkingApiController::class, 'status']);
Route::get('/parking/occupied', [ParkingApiController::class, 'getOccupied']);
Route::get('/parking/exit-detected', [ParkingApiController::class, 'exitDetected']);
Route::get('/parking/reset', [ParkingApiController::class, 'reset']);
Route::get('/parking/totals', [ParkingApiController::class, 'totals']);
Route::get('/parking/recent-activity', [ParkingApiController::class, 'recentActivity']);
Route::get('/parking/exit', [ParkingApiController::class, 'exit']);
Route::get('/parking/debug-status', [ParkingApiController::class, 'debugStatus']);
Route::post('/parking/entry', [ParkingApiController::class, 'entry']);
Route::post('/parking/exit', [ParkingApiController::class, 'exit']);
Route::post('/parking/confirm-exit', [ParkingApiController::class, 'confirmExit']);
Route::get('/parking/check-exit-confirmed', [ParkingApiController::class, 'checkExitConfirmed']);
Route::post('/parking/reset-exit-alert', [ParkingApiController::class, 'resetExitAlert']);

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});
