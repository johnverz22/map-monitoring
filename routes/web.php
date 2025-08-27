<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AccidentMapController;

Route::get('/', function () {
    return view('welcome');
});

// Accident monitoring routes
Route::get('/accident-map', [AccidentMapController::class, 'index'])->name('accident-map');
Route::get('/accident-map/alerts', [AccidentMapController::class, 'getAlerts'])->name('accident-map.alerts');
Route::post('/accident-map/alert', [AccidentMapController::class, 'receiveAlert'])->name('accident-map.receive-alert');
