<?php

use App\Http\Controllers\Api\V1\CustomerAuthController;
use App\Http\Controllers\Api\V1\GetConfigJsons;
use App\Http\Controllers\Api\V1\SearchController;
use Illuminate\Support\Facades\Route;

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

Route::post('login', [CustomerAuthController::class, 'login']);
Route::post('register', [CustomerAuthController::class, 'register']);
// Route::post('forget-password',SendTokenController::class);
// Route::post('reset-password',ResetPasswordController::class);

// Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
//     return $request->user();
// });

Route::prefix('v1')->group(function () {
    // Route::get('flights/list', ListAllFlightsController::class);
    Route::get('flights/search', [SearchController::class, 'search']);
    // Route::get('getLocationByIp/{ip}', GetConfigJsons::class);
    Route::get('configs/{locale?}', GetConfigJsons::class);
});

// Route::get('/payments/verify/{payment?}',[PaymentController::class,'paymentVerify'])->name('verify-payment');
// Route::get('payment-gateway', [PaymentController::class, 'pay']);

// Route::middleware('auth:sanctum')->group(function(){
//     $middleware = Auth::check() ? 'auth:sanctum' : null;
//     Route::get('profile', function(){dd(auth()->check());})->middleware($middleware);
// });
