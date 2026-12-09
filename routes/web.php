<?php

use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\AdministrationController;
use App\Http\Controllers\CarrierController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExceptionController;
use App\Http\Controllers\LocationController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ShipmentController;
use App\Http\Controllers\TrackingController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes — CargoTrace
|--------------------------------------------------------------------------
*/

// Public Welcome Landing Page
Route::get('/', function () {
    return view('welcome');
});

Route::middleware(['auth'])->group(function () {
    // -------------------------------------------------------------
    // Dashboard (Accessible by all roles; content dynamically scoped)
    // -------------------------------------------------------------
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // -------------------------------------------------------------
    // Shipments
    // -------------------------------------------------------------
    Route::get('/shipments', [ShipmentController::class, 'index'])->name('shipments.index');
    Route::get('/shipments/create', [ShipmentController::class, 'create'])->name('shipments.create')->middleware('role:admin,operator');
    Route::post('/shipments', [ShipmentController::class, 'store'])->name('shipments.store')->middleware('role:admin,operator');
    Route::get('/shipments/{id}', [ShipmentController::class, 'show'])->name('shipments.show');
    Route::get('/shipments/{id}/edit', [ShipmentController::class, 'edit'])->name('shipments.edit')->middleware('role:admin,operator');
    Route::match(['put', 'patch'], '/shipments/{id}', [ShipmentController::class, 'update'])->name('shipments.update')->middleware('role:admin,operator');
    Route::post('/shipments/{id}/status', [ShipmentController::class, 'updateStatus'])->name('shipments.status')->middleware('role:admin,operator');
    Route::delete('/shipments/{id}', [ShipmentController::class, 'destroy'])->name('shipments.destroy')->middleware('role:admin,operator');

    // -------------------------------------------------------------
    // Tracking Events
    // -------------------------------------------------------------
    Route::post('/shipments/{id}/tracking', [TrackingController::class, 'store'])->name('tracking.store')->middleware('role:admin,operator');

    // -------------------------------------------------------------
    // Exceptions Management
    // -------------------------------------------------------------
    Route::get('/exceptions', [ExceptionController::class, 'index'])->name('exceptions.index');
    Route::post('/shipments/{id}/exceptions', [ExceptionController::class, 'store'])->name('exceptions.store')->middleware('role:admin,operator');
    Route::patch('/exceptions/{id}', [ExceptionController::class, 'update'])->name('exceptions.update')->middleware('role:admin,operator');

    // -------------------------------------------------------------
    // Carriers & Locations
    // -------------------------------------------------------------
    Route::get('/carriers', [CarrierController::class, 'index'])->name('carriers.index')->middleware('role:admin,operator');
    Route::post('/carriers', [CarrierController::class, 'store'])->name('carriers.store')->middleware('role:admin');

    Route::get('/locations', [LocationController::class, 'index'])->name('locations.index')->middleware('role:admin,operator');
    Route::post('/locations', [LocationController::class, 'store'])->name('locations.store')->middleware('role:admin');

    // -------------------------------------------------------------
    // Notifications
    // -------------------------------------------------------------
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/{id}/read', [NotificationController::class, 'markAsRead'])->name('notifications.read');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllAsRead'])->name('notifications.read-all');

    // -------------------------------------------------------------
    // Audit Logs (Admin only)
    // -------------------------------------------------------------
    Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index')->middleware('role:admin');

    // -------------------------------------------------------------
    // Profile
    Route::middleware('role:admin')->prefix('administration')->name('administration.')->group(function () {
        Route::get('/', [AdministrationController::class, 'index'])->name('index');
        Route::patch('/users/{user}', [AdministrationController::class, 'updateUser'])->name('users.update');
        Route::patch('/scenarios/{scenario}', [AdministrationController::class, 'updateScenario'])->name('scenarios.update');
        Route::patch('/carriers/{carrier}', [AdministrationController::class, 'updateCarrier'])->name('carriers.update');
        Route::patch('/locations/{location}', [AdministrationController::class, 'updateLocation'])->name('locations.update');
    });
    // -------------------------------------------------------------
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
