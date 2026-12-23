<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\ProductReviewController;
use App\Http\Controllers\StoreController;
use App\Http\Middleware\StoreResponse;
use Illuminate\Support\Facades\Route;

Route::prefix('api')->middleware(StoreResponse::class)->group(function () {
    Route::get('catalog', [StoreController::class, 'catalog']);
    Route::get('session', [StoreController::class, 'session']);
    Route::put('cart', [StoreController::class, 'cart']);
    Route::delete('cart', [StoreController::class, 'clear']);
    Route::post('save/{id}', [StoreController::class, 'save'])->whereNumber('id');
    Route::post('coupon', [StoreController::class, 'coupon']);
    Route::post('login', [AuthenticatedSessionController::class, 'store'])->middleware('guest');
    Route::post('register', [RegisteredUserController::class, 'store'])->middleware(['guest', 'throttle:10,1']);
    Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])->middleware('auth');
    Route::post('checkout', [CheckoutController::class, 'store'])->middleware(['auth', 'role:customer']);
    Route::post('reviews/{id}', [ProductReviewController::class, 'store'])->middleware(['auth', 'role:customer']);
    Route::post('contact', [ContactController::class, 'send'])->middleware('throttle:5,1');
});
