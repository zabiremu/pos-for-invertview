<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\ReportController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| All routes require X-Tenant-ID header for tenant resolution.
| Protected routes also require Bearer token authentication.
|
*/

// Public routes (still require tenant context)
Route::middleware('tenant')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);
});

// Protected routes (require authentication + tenant context)
Route::middleware(['tenant', 'auth:sanctum'])->group(function () {
    
    // Auth
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);
    
    // Products
    Route::apiResource('products', ProductController::class);
    
    // Orders
    Route::apiResource('orders', OrderController::class)->except(['update', 'destroy']);
    Route::post('/orders/{order}/cancel', [OrderController::class, 'cancel']);
    Route::post('/orders/{order}/mark-paid', [OrderController::class, 'markAsPaid']);
    
    // Reports
    Route::get('/reports/daily-sales', [ReportController::class, 'dailySales']);
    Route::get('/reports/low-stock', [ReportController::class, 'lowStock']);
});
