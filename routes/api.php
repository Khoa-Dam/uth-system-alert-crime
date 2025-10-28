<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ReportController;

// Public routes
Route::get('/reports', [ReportController::class, 'index']);
Route::get('/reports/nearby', [ReportController::class, 'nearby']);
Route::get('/reports/counts', [ReportController::class, 'counts']);
Route::get('/reports/area-stats', [ReportController::class, 'areaStats']);
Route::get('/reports/bounds', [ReportController::class, 'getReportsInBounds']);
Route::get('/reports/search', [ReportController::class, 'searchByAddress']);

// Auth routes
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);
    
    // User can create reports
    Route::post('/reports', [ReportController::class, 'store']);

    // Admin only routes
    Route::middleware('role:admin')->group(function () {
        Route::get('/admin/ping', function () {
            return ['ok' => true, 'role' => 'admin'];
        });
    });
});
