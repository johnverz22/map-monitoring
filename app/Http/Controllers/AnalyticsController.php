<?php

namespace App\Http\Controllers;

use App\Models\Alert;
use App\Models\MonitoringZone;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class AnalyticsController extends Controller
{

    public function index()
    {
        // Get key metrics for the dashboard
        $totalAlerts = Alert::count();
        $validatedAlerts = Alert::where('validation_status', 'validated')->count();
        $rejectedAlerts = Alert::where('validation_status', 'rejected')->count();
        $pendingAlerts = Alert::where('validation_status', 'pending')->count();
        
        // Average response time (from validated to dispatched)
        $avgResponseTime = Alert::whereNotNull('validated_at')
            ->whereNotNull('dispatched_at')
            ->selectRaw('AVG(JULIANDAY(dispatched_at) - JULIANDAY(validated_at)) * 24 * 60 as avg_minutes')
            ->value('avg_minutes');

        // Average resolution time (from dispatched to resolved)
        $avgResolutionTime = Alert::where('status', 'resolved')
            ->whereNotNull('dispatched_at')
            ->whereNotNull('resolved_at')
            ->selectRaw('AVG(JULIANDAY(resolved_at) - JULIANDAY(dispatched_at)) * 24 * 60 as avg_minutes')
            ->value('avg_minutes');

        return view('analytics.dashboard', compact(
            'totalAlerts',
            'validatedAlerts', 
            'rejectedAlerts',
            'pendingAlerts',
            'avgResponseTime',
            'avgResolutionTime'
        ));
    }

    public function getHeatmapData()
    {
        $alerts = Alert::where('validation_status', 'validated')
            ->select('latitude', 'longitude', 'severity')
            ->get()
            ->map(function ($alert) {
                return [
                    'lat' => (float) $alert->latitude,
                    'lng' => (float) $alert->longitude,
                    'weight' => $this->getSeverityWeight($alert->severity)
                ];
            });

        return response()->json($alerts);
    }

    public function getTimeSeriesData()
    {
        $last30Days = Alert::where('created_at', '>=', Carbon::now()->subDays(30))
            ->selectRaw('DATE(created_at) as date, COUNT(*) as count')
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        return response()->json($last30Days);
    }

    public function getSeverityDistribution()
    {
        $distribution = Alert::where('validation_status', 'validated')
            ->selectRaw('severity, COUNT(*) as count')
            ->groupBy('severity')
            ->get();

        return response()->json($distribution);
    }

    public function getResponseTimeAnalysis()
    {
        $responseData = Alert::whereNotNull('validated_at')
            ->whereNotNull('dispatched_at')
            ->selectRaw('
                severity,
                AVG(JULIANDAY(dispatched_at) - JULIANDAY(validated_at)) * 24 * 60 as avg_response_minutes,
                MIN(JULIANDAY(dispatched_at) - JULIANDAY(validated_at)) * 24 * 60 as min_response_minutes,
                MAX(JULIANDAY(dispatched_at) - JULIANDAY(validated_at)) * 24 * 60 as max_response_minutes,
                COUNT(*) as count
            ')
            ->groupBy('severity')
            ->get();

        return response()->json($responseData);
    }

    public function getHourlyPatterns()
    {
        $hourlyData = Alert::where('validation_status', 'validated')
            ->selectRaw('CAST(strftime("%H", created_at) AS INTEGER) as hour, COUNT(*) as count')
            ->groupBy('hour')
            ->orderBy('hour')
            ->get();

        return response()->json($hourlyData);
    }

    public function getZoneAnalysis()
    {
        $zones = MonitoringZone::with(['alerts' => function($query) {
            $query->where('validation_status', 'validated');
        }])->get();

        $zoneData = $zones->map(function($zone) {
            $alerts = $zone->alerts;
            $avgResponseTime = $alerts->whereNotNull('validated_at')
                ->whereNotNull('dispatched_at')
                ->avg(function($alert) {
                    return Carbon::parse($alert->dispatched_at)->diffInMinutes(Carbon::parse($alert->validated_at));
                });

            return [
                'name' => $zone->name,
                'total_alerts' => $alerts->count(),
                'high_severity' => $alerts->where('severity', 'high')->count(),
                'avg_response_time' => round($avgResponseTime ?? 0, 2),
                'coordinates' => [
                    'lat' => $zone->center_latitude,
                    'lng' => $zone->center_longitude
                ]
            ];
        });

        return response()->json($zoneData);
    }

    public function getValidationEfficiency()
    {
        $validationData = Alert::selectRaw('
            DATE(created_at) as date,
            COUNT(*) as total_reports,
            SUM(CASE WHEN validation_status = "validated" THEN 1 ELSE 0 END) as validated_count,
            SUM(CASE WHEN validation_status = "rejected" THEN 1 ELSE 0 END) as rejected_count,
            AVG(CASE 
                WHEN validated_at IS NOT NULL 
                THEN JULIANDAY(validated_at) - JULIANDAY(created_at) 
                ELSE NULL 
            END) * 24 * 60 as avg_validation_time_minutes
        ')
        ->where('created_at', '>=', Carbon::now()->subDays(30))
        ->groupBy('date')
        ->orderBy('date')
        ->get();

        return response()->json($validationData);
    }

    private function getSeverityWeight($severity)
    {
        return match($severity) {
            'critical' => 4,
            'high' => 3,
            'medium' => 2,
            'low' => 1,
            default => 1
        };
    }
}