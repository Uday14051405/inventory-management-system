<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\SupplierController;
use App\Http\Controllers\Api\StockController;
use App\Http\Controllers\Api\PurchaseOrderController;
use App\Http\Controllers\Api\SalesOrderController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

// Define all API endpoints in a reusable closure
$apiRoutes = function () {
    // Public routes
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);

    // Authenticated routes
    Route::middleware('auth:sanctum')->group(function () {
        // Auth profile
        Route::get('/me', [AuthController::class, 'me']);
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::put('/change-password', [AuthController::class, 'changePassword']);

        // Categories CRUD
        Route::apiResource('categories', CategoryController::class);

        // Products CRUD
        Route::post('/products/{id}/restore', [ProductController::class, 'restore']);
        Route::apiResource('products', ProductController::class);

        // Suppliers CRUD
        Route::post('/suppliers/{id}/restore', [SupplierController::class, 'restore']);
        Route::apiResource('suppliers', SupplierController::class);

        // Stock Management
        Route::post('/stock/add', [StockController::class, 'add']);
        Route::post('/stock/reduce', [StockController::class, 'reduce']);
        Route::get('/stock/history', [StockController::class, 'history']);

        // Purchase Orders
        Route::apiResource('purchase-orders', PurchaseOrderController::class);

        // Sales Orders
        Route::apiResource('sales-orders', SalesOrderController::class);
    });
};

// 1. Versioned routes with rate limiting
Route::prefix('v1')->middleware('throttle:api')->group($apiRoutes);
