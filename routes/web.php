<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\AccidentMapController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';

// Public API for mobile apps
Route::post('/api/accident-alert', [AccidentMapController::class, 'receiveAlert'])->name('api.accident-alert');

// Protected accident monitoring routes
Route::middleware(['auth', 'town.officer'])->group(function () {
    Route::get('/accident-map', [AccidentMapController::class, 'index'])->name('accident-map');
    Route::get('/accident-map/alerts', [AccidentMapController::class, 'getAlerts'])->name('accident-map.alerts');
    Route::patch('/accident-map/alerts/{alert}', [AccidentMapController::class, 'updateAlert'])->name('accident-map.update-alert');
    
    // Monitoring zones
    Route::get('/accident-map/zones', [AccidentMapController::class, 'getMonitoringZones'])->name('accident-map.zones');
    Route::post('/accident-map/zones', [AccidentMapController::class, 'createMonitoringZone'])->name('accident-map.create-zone');
    Route::patch('/accident-map/zones/{zone}', [AccidentMapController::class, 'updateMonitoringZone'])->name('accident-map.update-zone');
    Route::delete('/accident-map/zones/{zone}', [AccidentMapController::class, 'deleteMonitoringZone'])->name('accident-map.delete-zone');
});
