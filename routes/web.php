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

// Public API for Citizen App
Route::post('/api/citizen/report-accident', [AccidentMapController::class, 'receiveAlert'])->name('api.citizen.report-accident');

// Public API for Respondent App
Route::prefix('api/respondent')->group(function () {
    Route::get('/alerts', [AccidentMapController::class, 'getValidatedAlerts'])->name('api.respondent.alerts');
    Route::post('/alerts/{alert}/respond', [AccidentMapController::class, 'respondToAlert'])->name('api.respondent.respond');
});

// Protected validation dashboard routes
Route::middleware(['auth', 'town.officer'])->group(function () {
    Route::get('/validation-dashboard', [AccidentMapController::class, 'index'])->name('validation-dashboard');
    Route::get('/validation-dashboard/alerts', [AccidentMapController::class, 'getAlertsForValidation'])->name('validation-dashboard.alerts');
    Route::post('/validation-dashboard/alerts/{alert}/validate', [AccidentMapController::class, 'validateAlert'])->name('validation-dashboard.validate');
    
    // Monitoring zones
    Route::get('/validation-dashboard/zones', [AccidentMapController::class, 'getMonitoringZones'])->name('validation-dashboard.zones');
    Route::post('/validation-dashboard/zones', [AccidentMapController::class, 'createMonitoringZone'])->name('validation-dashboard.create-zone');
    Route::patch('/validation-dashboard/zones/{zone}', [AccidentMapController::class, 'updateMonitoringZone'])->name('validation-dashboard.update-zone');
    Route::delete('/validation-dashboard/zones/{zone}', [AccidentMapController::class, 'deleteMonitoringZone'])->name('validation-dashboard.delete-zone');
    
    // Analytics Dashboard
    Route::get('/analytics', [App\Http\Controllers\AnalyticsController::class, 'index'])->name('analytics.dashboard');
    Route::get('/analytics/heatmap-data', [App\Http\Controllers\AnalyticsController::class, 'getHeatmapData'])->name('analytics.heatmap');
    Route::get('/analytics/time-series', [App\Http\Controllers\AnalyticsController::class, 'getTimeSeriesData'])->name('analytics.timeseries');
    Route::get('/analytics/severity-distribution', [App\Http\Controllers\AnalyticsController::class, 'getSeverityDistribution'])->name('analytics.severity');
    Route::get('/analytics/response-time', [App\Http\Controllers\AnalyticsController::class, 'getResponseTimeAnalysis'])->name('analytics.response');
    Route::get('/analytics/hourly-patterns', [App\Http\Controllers\AnalyticsController::class, 'getHourlyPatterns'])->name('analytics.hourly');
    Route::get('/analytics/zone-analysis', [App\Http\Controllers\AnalyticsController::class, 'getZoneAnalysis'])->name('analytics.zones');
    Route::get('/analytics/validation-efficiency', [App\Http\Controllers\AnalyticsController::class, 'getValidationEfficiency'])->name('analytics.validation');
});
