<?php

use App\Http\Controllers\Api\V1\AchievementController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\DashboardController;
use App\Http\Controllers\Api\V1\EmergencyContactController;
use App\Http\Controllers\Api\V1\FavoriteController;
use App\Http\Controllers\Api\V1\GoalController;
use App\Http\Controllers\Api\V1\ProfileController;
use App\Http\Controllers\Api\V1\RentalBikeController;
use App\Http\Controllers\Api\V1\RentalQuoteController;
use App\Http\Controllers\Api\V1\RentalReviewController;
use App\Http\Controllers\Api\V1\RentalShopController;
use App\Http\Controllers\Api\V1\ReservationController;
use App\Http\Controllers\Api\V1\RideController;
use App\Http\Controllers\Api\V1\UserController;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Route;

Route::get('/health', function (): JsonResponse {
    return response()->json([
        'success' => true,
        'message' => 'GreenRide API is running',
    ]);
})->name('api.v1.health');

// Avatars are public images, served without depending on a storage symlink.
Route::get('/user-avatars/{avatar}.jpg', [ProfileController::class, 'avatar'])
    ->whereUuid('avatar')->name('api.v1.user-avatars.show');
Route::get('/rental-images/{image}', [RentalShopController::class, 'image'])
    ->where('image', '[0-9a-fA-F-]{36}\.(jpg|jpeg|png|webp)')->name('api.v1.rental-images.show');

Route::prefix('auth')->name('api.v1.auth.')->controller(AuthController::class)->group(function (): void {
    Route::post('/register', 'register')->middleware('throttle:10,1')->name('register');
    Route::post('/login', 'login')->middleware('throttle:10,1')->name('login');

    Route::middleware('auth:sanctum')->group(function (): void {
        Route::get('/me', 'me')->name('me');
        Route::post('/logout', 'logout')->name('logout');
    });
});

Route::middleware(['auth:sanctum'])->group(function (): void {
    Route::middleware('role:admin')->group(function (): void {
        Route::get('/users', [UserController::class, 'index']);
        Route::post('/users', [UserController::class, 'store']);
        Route::patch('/users/{user}', [UserController::class, 'update']);
        Route::delete('/users/{user}', [UserController::class, 'destroy']);
    });
    Route::get('/profile', [ProfileController::class, 'show']);
    Route::patch('/profile', [ProfileController::class, 'update']);
    Route::post('/profile', [ProfileController::class, 'update']);
    Route::get('/dashboard', DashboardController::class);
    Route::get('/rides', [RideController::class, 'index']);
    Route::post('/rides', [RideController::class, 'store']);
    Route::get('/rides/policy', [RideController::class, 'policy']);
    Route::get('/rides/{ride}/route', [RideController::class, 'route']);
    Route::get('/rides/{ride}', [RideController::class, 'show']);
    Route::get('/goals', [GoalController::class, 'index']);
    Route::post('/goals', [GoalController::class, 'store']);
    Route::get('/achievements', AchievementController::class);
    Route::get('/rental-shops', [RentalShopController::class, 'index']);
    Route::middleware('role:provider,admin')->group(function (): void {
        Route::get('/my-shop', [RentalShopController::class, 'mine']);
        Route::post('/my-shop', [RentalShopController::class, 'store']);
        Route::patch('/rental-shops/{shop}', [RentalShopController::class, 'update']);
        Route::post('/rental-shops/{shop}/publish', [RentalShopController::class, 'publish']);
        Route::post('/rental-shops/{shop}/unpublish', [RentalShopController::class, 'unpublish']);
        Route::delete('/rental-shops/{shop}', [RentalShopController::class, 'destroy']);
        Route::post('/my-shop/bikes', [RentalBikeController::class, 'store']);
        Route::patch('/rental-bikes/{bike}', [RentalBikeController::class, 'update']);
        Route::delete('/rental-bikes/{bike}', [RentalBikeController::class, 'destroy']);
    });
    Route::get('/rental-shops/{shop}', [RentalShopController::class, 'show']);
    Route::get('/rental-bikes', [RentalBikeController::class, 'index']);
    Route::get('/rental-bikes/{bike}', [RentalBikeController::class, 'show']);
    Route::get('/rental-bikes/{bike}/reviews', [RentalReviewController::class, 'bike']);
    Route::get('/rental-shops/{shop}/reviews', [RentalReviewController::class, 'shop']);
    Route::match(['PUT', 'DELETE'], '/rental-bikes/{bike}/reviews', [RentalReviewController::class, 'bike'])->middleware('throttle:20,1');
    Route::match(['PUT', 'DELETE'], '/rental-shops/{shop}/reviews', [RentalReviewController::class, 'shop'])->middleware('throttle:20,1');
    Route::post('/rental-quotes', [RentalQuoteController::class, 'store'])->middleware('throttle:60,1');
    Route::middleware('role:provider,admin')->group(function (): void {
        Route::get('/provider/reservations', [ReservationController::class, 'managed']);
        Route::post('/provider/reservations/{reservation}/action', [ReservationController::class, 'action'])->middleware('throttle:60,1');
    });
    Route::get('/reservations', [ReservationController::class, 'index']);
    Route::post('/reservations', [ReservationController::class, 'store'])->middleware('throttle:30,1');
    Route::get('/reservations/{reservation}', [ReservationController::class, 'show']);
    Route::post('/reservations/{reservation}/cancel', [ReservationController::class, 'cancel']);
    Route::post('/reservations/{reservation}/reschedule-quote', [ReservationController::class, 'rescheduleQuote'])->middleware('throttle:60,1');
    Route::post('/reservations/{reservation}/reschedule', [ReservationController::class, 'reschedule'])->middleware('throttle:30,1');
    Route::put('/favorites/bikes/{bike}', [FavoriteController::class, 'bikePut']);
    Route::delete('/favorites/bikes/{bike}', [FavoriteController::class, 'bikeDelete']);
    Route::put('/favorites/shops/{shop}', [FavoriteController::class, 'shopPut']);
    Route::delete('/favorites/shops/{shop}', [FavoriteController::class, 'shopDelete']);
    Route::get('/emergency-contacts', EmergencyContactController::class);
});
