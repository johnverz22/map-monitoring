<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class AccidentMapController extends Controller
{
    /**
     * Display the accident monitoring map interface
     */
    public function index()
    {
        return view('accident-map');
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
            'timestamp' => 'nullable|date'
        ]);

        // In a real application, you'd save this to database
        // For now, we'll broadcast it via WebSocket/Server-Sent Events
        $alertData = [
            'id' => uniqid(),
            'latitude' => $request->latitude,
            'longitude' => $request->longitude,
            'description' => $request->description ?? 'Accident reported',
            'severity' => $request->severity ?? 'medium',
            'timestamp' => $request->timestamp ?? now()->toISOString(),
            'created_at' => now()->toISOString()
        ];

        // Broadcast to connected clients (simplified for demo)
        // In production, use Laravel Broadcasting with Pusher/Redis
        
        return response()->json([
            'success' => true,
            'message' => 'Alert received successfully',
            'alert' => $alertData
        ]);
    }

    /**
     * Get current active alerts
     */
    public function getAlerts(): JsonResponse
    {
        // In a real application, fetch from database
        // For demo purposes, return sample data
        $alerts = [
            [
                'id' => 'alert_1',
                'latitude' => 40.7128,
                'longitude' => -74.0060,
                'description' => 'Vehicle collision on Main St',
                'severity' => 'high',
                'timestamp' => now()->subMinutes(5)->toISOString()
            ],
            [
                'id' => 'alert_2',
                'latitude' => 40.7589,
                'longitude' => -73.9851,
                'description' => 'Minor fender bender',
                'severity' => 'low',
                'timestamp' => now()->subMinutes(15)->toISOString()
            ]
        ];

        return response()->json($alerts);
    }
}