<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CarrierController;
use App\Http\Controllers\Api\ExceptionController;
use App\Http\Controllers\Api\LocationController;
use App\Http\Controllers\Api\ShipmentController;
use App\Http\Controllers\Api\TrackingController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes — CargoTrace Platform
|--------------------------------------------------------------------------
| Conforms strictly to PPT Slide 12 & 13 requirements:
| - Authentication: /api/register, /api/login, /api/logout, /api/user
| - Shipments: GET, POST, GET {id}, PUT/PATCH {id}, DELETE {id}
| - Tracking: GET {id}/tracking, POST {id}/tracking
| - Resources: GET/POST /api/carriers, GET/POST /api/locations
| - Exceptions: GET/POST /api/shipments/{id}/exceptions, PATCH /api/exceptions/{id}
*/

// Public Authentication
Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1')->name('api.register');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1')->name('api.login');

// Protected API Endpoints (Requires valid Bearer token via Laravel Sanctum)
Route::middleware('auth:sanctum')->group(function () {
    // Current User Profile & Logout
    Route::post('/logout', [AuthController::class, 'logout'])->name('api.logout');
    Route::get('/user', [AuthController::class, 'user'])->name('api.user');

    // Shipments CRUD & Scoped Access
    Route::get('/shipments', [ShipmentController::class, 'index'])->name('api.shipments.index');
    Route::post('/shipments', [ShipmentController::class, 'store'])->middleware('role:admin,operator')->name('api.shipments.store');
    Route::get('/shipments/{id}', [ShipmentController::class, 'show'])->name('api.shipments.show');
    Route::match(['put', 'patch'], '/shipments/{id}', [ShipmentController::class, 'update'])->middleware('role:admin,operator')->name('api.shipments.update');
    Route::delete('/shipments/{id}', [ShipmentController::class, 'destroy'])->middleware('role:admin,operator')->name('api.shipments.destroy');

    // Tracking Timeline & Events
    Route::get('/shipments/{id}/tracking', [TrackingController::class, 'index'])->name('api.tracking.index');
    Route::post('/shipments/{id}/tracking', [TrackingController::class, 'store'])->middleware('role:admin,operator')->name('api.tracking.store');

    // Exceptions Management
    Route::get('/shipments/{id}/exceptions', [ExceptionController::class, 'index'])->name('api.exceptions.index');
    Route::post('/shipments/{id}/exceptions', [ExceptionController::class, 'store'])->middleware('role:admin,operator')->name('api.exceptions.store');
    Route::patch('/exceptions/{id}', [ExceptionController::class, 'update'])->middleware('role:admin,operator')->name('api.exceptions.update');

    // Carriers & Locations
    Route::get('/carriers', [CarrierController::class, 'index'])->name('api.carriers.index');
    Route::post('/carriers', [CarrierController::class, 'store'])->middleware('role:admin')->name('api.carriers.store');
    Route::get('/locations', [LocationController::class, 'index'])->name('api.locations.index');
    Route::post('/locations', [LocationController::class, 'store'])->middleware('role:admin')->name('api.locations.store');
});
