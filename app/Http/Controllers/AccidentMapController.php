<?php

namespace App\Http\Controllers;

use App\Events\AlertReceived;
use App\Events\AlertValidated;
use App\Events\AlertDispatched;
use App\Models\Alert;
use App\Models\MonitoringZone;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class AccidentMapController extends Controller
{
    /**
     * Display the validation dashboard for validators
     */
    public function index()
    {
        $monitoringZones = MonitoringZone::active()->get();
        $pendingAlerts = Alert::pendingValidation()
            ->with(['validatedBy', 'respondedBy'])
            ->orderBy('alert_timestamp', 'desc')
            ->get();
            
        return view('accident-map', compact('monitoringZones', 'pendingAlerts'));
    }

    /**
     * Receive accident alerts from citizen app (with image)
     */
    public function receiveAlert(Request $request): JsonResponse
    {
        $request->validate([
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
            'description' => 'nullable|string|max:255',
            'severity' => 'nullable|in:low,medium,high,critical',
            'timestamp' => 'nullable|date',
            'image' => 'required|image|mimes:jpeg,png,jpg|max:5120', // 5MB max
            'citizen_name' => 'required|string|max:255',
            'citizen_phone' => 'nullable|string|max:20',
            'metadata' => 'nullable|array'
        ]);

        // Store the uploaded image
        $imagePath = null;
        if ($request->hasFile('image')) {
            $imagePath = $request->file('image')->store('accident-images', 'public');
        }

        $alert = Alert::create([
            'latitude' => $request->latitude,
            'longitude' => $request->longitude,
            'description' => $request->description ?? 'Accident reported',
            'severity' => $request->severity ?? 'medium',
            'status' => 'pending_validation',
            'alert_timestamp' => $request->timestamp ?? now(),
            'image_path' => $imagePath,
            'citizen_name' => $request->citizen_name,
            'citizen_phone' => $request->citizen_phone,
            'metadata' => $request->metadata
        ]);

        // Broadcast to validation dashboard
        broadcast(new AlertReceived($alert));
        
        return response()->json([
            'success' => true,
            'message' => 'Alert received and pending validation',
            'alert_id' => $alert->id,
            'status' => 'pending_validation'
        ]);
    }

    /**
     * Validate an alert (approve/reject)
     */
    public function validateAlert(Request $request, Alert $alert): JsonResponse
    {
        $request->validate([
            'action' => 'required|in:validate,reject',
            'notes' => 'nullable|string|max:1000'
        ]);

        $status = $request->action === 'validate' ? 'validated' : 'rejected';
        
        $alert->update([
            'validation_status' => $request->action === 'validate' ? 'validated' : 'rejected',
            'status' => $status,
            'validated_by' => Auth::id(),
            'validated_at' => now(),
            'validation_notes' => $request->notes
        ]);

        // If validated, broadcast to respondent app
        if ($request->action === 'validate') {
            broadcast(new AlertValidated($alert));
        }

        return response()->json([
            'success' => true,
            'message' => $request->action === 'validate' ? 'Alert validated and sent to respondents' : 'Alert rejected',
            'alert' => $alert->load(['validatedBy:id,name'])
        ]);
    }

    /**
     * Get alerts for validation dashboard
     */
    public function getAlertsForValidation(Request $request): JsonResponse
    {
        $query = Alert::with(['validatedBy:id,name', 'respondedBy:id,name']);

        // Filter by validation status
        if ($request->has('validation_status')) {
            $query->where('validation_status', $request->validation_status);
        }

        // Filter by status
        if ($request->has('status')) {
            $query->where('status', $request->status);
        } else {
            // Default to show pending validation
            $query->where('status', 'pending_validation');
        }

        $alerts = $query->orderBy('alert_timestamp', 'desc')->get();

        // Add image URLs
        $alerts->each(function ($alert) {
            $alert->image_url = $alert->image_path ? asset('storage/' . $alert->image_path) : null;
        });

        return response()->json($alerts);
    }

    /**
     * API for Respondent App - Get validated alerts
     */
    public function getValidatedAlerts(Request $request): JsonResponse
    {
        $query = Alert::where('validation_status', 'validated')
            ->whereIn('status', ['validated', 'dispatched', 'responding'])
            ->with(['validatedBy:id,name', 'respondedBy:id,name']);

        // Filter by location radius for nearby alerts
        if ($request->has('lat') && $request->has('lng') && $request->has('radius')) {
            $query->inRadius($request->lat, $request->lng, $request->radius);
        }

        $alerts = $query->orderBy('alert_timestamp', 'desc')->get();

        // Add image URLs and format for mobile app
        $alerts->each(function ($alert) {
            $alert->image_url = $alert->image_path ? asset('storage/' . $alert->image_path) : null;
            $alert->google_maps_url = "https://www.google.com/maps/dir/?api=1&destination={$alert->latitude},{$alert->longitude}";
        });

        return response()->json($alerts);
    }

    /**
     * API for Respondent App - Respond to alert
     */
    public function respondToAlert(Request $request, Alert $alert): JsonResponse
    {
        $request->validate([
            'respondent_id' => 'required|exists:users,id',
            'action' => 'required|in:respond,resolve',
            'notes' => 'nullable|string|max:1000',
            'response_metadata' => 'nullable|array'
        ]);

        $updateData = [];

        if ($request->action === 'respond') {
            $updateData = [
                'status' => 'responding',
                'responded_by' => $request->respondent_id,
                'responded_at' => now()
            ];
        } elseif ($request->action === 'resolve') {
            $updateData = [
                'status' => 'resolved',
                'response_notes' => $request->notes,
                'response_metadata' => $request->response_metadata
            ];
        }

        $alert->update($updateData);

        // Broadcast status update
        broadcast(new AlertDispatched($alert));

        return response()->json([
            'success' => true,
            'message' => $request->action === 'respond' ? 'Response acknowledged' : 'Alert resolved',
            'alert' => $alert->load(['respondedBy:id,name'])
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