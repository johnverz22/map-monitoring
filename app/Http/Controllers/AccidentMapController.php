<?php

namespace App\Http\Controllers;

use App\Events\AlertReceived;
use App\Models\Alert;
use App\Models\MonitoringZone;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

class AccidentMapController extends Controller
{

    /**
     * Display the accident monitoring map interface
     */
    public function index()
    {
        $monitoringZones = MonitoringZone::active()->get();
        return view('accident-map', compact('monitoringZones'));
    }

    /**
     * Receive accident alerts from mobile app
     */
    public function receiveAlert(Request $request): JsonResponse
    {
        $request->validate([
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
            'description' => 'nullable|string|max:255',
            'severity' => 'nullable|in:low,medium,high,critical',
            'timestamp' => 'nullable|date',
            'metadata' => 'nullable|array'
        ]);

        $alert = Alert::create([
            'latitude' => $request->latitude,
            'longitude' => $request->longitude,
            'description' => $request->description ?? 'Accident reported',
            'severity' => $request->severity ?? 'medium',
            'alert_timestamp' => $request->timestamp ?? now(),
            'metadata' => $request->metadata
        ]);

        // Broadcast real-time alert
        broadcast(new AlertReceived($alert));
        
        return response()->json([
            'success' => true,
            'message' => 'Alert received successfully',
            'alert' => $alert
        ]);
    }

    /**
     * Get current active alerts
     */
    public function getAlerts(Request $request): JsonResponse
    {
        $query = Alert::with('acknowledgedBy:id,name');

        // Filter by status
        if ($request->has('status')) {
            $query->where('status', $request->status);
        } else {
            $query->whereIn('status', ['active', 'acknowledged']);
        }

        // Filter by severity
        if ($request->has('severity')) {
            $query->where('severity', $request->severity);
        }

        // Filter by radius
        if ($request->has('lat') && $request->has('lng') && $request->has('radius')) {
            $query->inRadius($request->lat, $request->lng, $request->radius);
        }

        $alerts = $query->orderBy('alert_timestamp', 'desc')->get();

        return response()->json($alerts);
    }

    /**
     * Update alert status (acknowledge, resolve, dismiss)
     */
    public function updateAlert(Request $request, Alert $alert): JsonResponse
    {
        $request->validate([
            'status' => 'required|in:active,acknowledged,resolved,dismissed',
            'notes' => 'nullable|string|max:1000'
        ]);

        $updateData = [
            'status' => $request->status,
            'notes' => $request->notes
        ];

        if ($request->status === 'acknowledged' && $alert->status !== 'acknowledged') {
            $updateData['acknowledged_by'] = Auth::id();
            $updateData['acknowledged_at'] = now();
        }

        $alert->update($updateData);

        return response()->json([
            'success' => true,
            'message' => 'Alert updated successfully',
            'alert' => $alert->load('acknowledgedBy:id,name')
        ]);
    }

    /**
     * Get monitoring zones
     */
    public function getMonitoringZones(): JsonResponse
    {
        $zones = MonitoringZone::active()->get();
        return response()->json($zones);
    }

    /**
     * Create monitoring zone
     */
    public function createMonitoringZone(Request $request): JsonResponse
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'coordinates' => 'required|array',
            'center_lat' => 'required|numeric|between:-90,90',
            'center_lng' => 'required|numeric|between:-180,180',
            'color' => 'nullable|string|regex:/^#[0-9A-Fa-f]{6}$/'
        ]);

        $zone = MonitoringZone::create($request->all());

        return response()->json([
            'success' => true,
            'message' => 'Monitoring zone created successfully',
            'zone' => $zone
        ]);
    }

    /**
     * Update monitoring zone
     */
    public function updateMonitoringZone(Request $request, MonitoringZone $zone): JsonResponse
    {
        $request->validate([
            'name' => 'sometimes|string|max:255',
            'description' => 'nullable|string',
            'coordinates' => 'sometimes|array',
            'center_lat' => 'sometimes|numeric|between:-90,90',
            'center_lng' => 'sometimes|numeric|between:-180,180',
            'color' => 'nullable|string|regex:/^#[0-9A-Fa-f]{6}$/',
            'is_active' => 'sometimes|boolean'
        ]);

        $zone->update($request->all());

        return response()->json([
            'success' => true,
            'message' => 'Monitoring zone updated successfully',
            'zone' => $zone
        ]);
    }

    /**
     * Delete monitoring zone
     */
    public function deleteMonitoringZone(MonitoringZone $zone): JsonResponse
    {
        $zone->delete();

        return response()->json([
            'success' => true,
            'message' => 'Monitoring zone deleted successfully'
        ]);
    }
}