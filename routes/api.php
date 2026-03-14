<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\V1\ProviderController;
use App\Http\Controllers\Api\V1\AppointmentController;
use App\Http\Controllers\Api\V1\AuthController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

Route::prefix('v1')->group(function () {
    // Auth routes
    Route::post('/login', [AuthController::class, 'login']);

    // Public routes (what customers see)
    Route::get('/providers/{slug}', [ProviderController::class, 'getProvider']);
    Route::get('/providers/{slug}/slots', [ProviderController::class, 'getSlots']);
    Route::post('/appointments', [AppointmentController::class, 'store']);

    // Admin protected routes
    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/appointments', [AppointmentController::class, 'index']); // For admin view
        Route::delete('/appointments/{id}', [AppointmentController::class, 'destroy']);
        Route::post('/logout', [AuthController::class, 'logout']);

        // Settings & Schedule Management
        Route::get('/provider/me', [ProviderController::class, 'showMe']);
        Route::get('/provider/me/schedules', [ProviderController::class, 'getSchedule']);
        Route::post('/provider/me/schedules', [ProviderController::class, 'updateSchedule']);
        Route::get('/provider/me/daily-schedule', [ProviderController::class, 'getDailySchedule']);
        Route::post('/provider/me/daily-schedule', [ProviderController::class, 'updateDailySchedule']);
        
        Route::post('/provider/me/settings', [ProviderController::class, 'updateSettings']);


        // Retrieve current authenticated user
        Route::get('/user', function (Request $request) {
            return $request->user();
        });
    });
});
