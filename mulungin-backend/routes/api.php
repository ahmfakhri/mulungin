<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\BatchController;
use App\Http\Controllers\AdminAccountController;

// Public Routes
Route::post('/auth/login', [AuthController::class, 'login']);
Route::post('/auth/register', [AuthController::class, 'register']);
Route::get('/categories', [CategoryController::class, 'index']);

// Protected Routes (Butuh Bearer Token)
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/auth/me', [AuthController::class, 'me']);
    Route::post('/auth/logout', [AuthController::class, 'logout']);

    // Account management is limited to existing customer and collector accounts.
    Route::get('/admin/accounts', [AdminAccountController::class, 'index']);
    Route::patch('/admin/accounts/{user}/status', [AdminAccountController::class, 'updateStatus']);
    
    // Categories Admin
    Route::post('/categories', [CategoryController::class, 'store']);
    Route::put('/categories/{category}', [CategoryController::class, 'update']);
    Route::delete('/categories/{category}', [CategoryController::class, 'destroy']);

    // Bookings
    Route::get('/bookings', [BookingController::class, 'index']);
    Route::post('/bookings', [BookingController::class, 'store']);
    Route::get('/bookings/{id}', [BookingController::class, 'show']);

    // Batches & Collector Workflow
    Route::get('/batches', [BatchController::class, 'index']);
    Route::post('/batches', [BatchController::class, 'store']); // Admin buat batch
    Route::put('/bookings/{id}/complete', [BatchController::class, 'completeBooking']); // Pengepul input timbangan
});