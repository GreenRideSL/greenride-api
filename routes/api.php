<?php

use App\Http\Controllers\Api\V1\AuthController;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Route;

Route::get('/health', function (): JsonResponse {
    return response()->json([
        'success' => true,
        'message' => 'GreenRide API is running',
    ]);
})->name('api.v1.health');

Route::prefix('auth')->name('api.v1.auth.')->controller(AuthController::class)->group(function (): void {
    Route::post('/register', 'register')->middleware('throttle:10,1')->name('register');
    Route::post('/login', 'login')->middleware('throttle:10,1')->name('login');

    Route::middleware('auth:sanctum')->group(function (): void {
        Route::get('/me', 'me')->name('me');
        Route::post('/logout', 'logout')->name('logout');
    });
});
