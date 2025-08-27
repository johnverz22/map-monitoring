<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Alert;
use App\Models\MonitoringZone;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AccidentMapSeeder extends Seeder
{
    public function run(): void
    {
        // Create sample users
        $admin = User::create([
            'name' => 'Admin User',
            'email' => 'admin@townhall.gov',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'is_active' => true,
        ]);

        $officer = User::create([
            'name' => 'Officer Smith',
            'email' => 'officer@townhall.gov',
            'password' => Hash::make('password'),
            'role' => 'officer',
            'is_active' => true,
        ]);

        $dispatcher = User::create([
            'name' => 'Dispatcher Jones',
            'email' => 'dispatcher@townhall.gov',
            'password' => Hash::make('password'),
            'role' => 'dispatcher',
            'is_active' => true,
        ]);

        // Create sample monitoring zones for La Union, Philippines
        $sanFernandoZone = MonitoringZone::create([
            'name' => 'San Fernando City Center',
            'description' => 'Main commercial and government district of La Union',
            'coordinates' => [[
                [120.3150, 16.6150],
                [120.3250, 16.6150],
                [120.3250, 16.6250],
                [120.3150, 16.6250],
                [120.3150, 16.6150]
            ]],
            'center_lat' => 16.6200,
            'center_lng' => 120.3200,
            'color' => '#e74c3c',
            'is_active' => true,
        ]);

        $bauangZone = MonitoringZone::create([
            'name' => 'Bauang Beach Area',
            'description' => 'Tourist beach area with heavy weekend traffic',
            'coordinates' => [[
                [120.3300, 16.5300],
                [120.3450, 16.5300],
                [120.3450, 16.5450],
                [120.3300, 16.5450],
                [120.3300, 16.5300]
            ]],
            'center_lat' => 16.5375,
            'center_lng' => 120.3375,
            'color' => '#3498db',
            'is_active' => true,
        ]);

        $agooZone = MonitoringZone::create([
            'name' => 'Agoo Highway Junction',
            'description' => 'Major highway intersection - accident-prone area',
            'coordinates' => [[
                [120.3600, 16.3150],
                [120.3750, 16.3150],
                [120.3750, 16.3300],
                [120.3600, 16.3300],
                [120.3600, 16.3150]
            ]],
            'center_lat' => 16.3225,
            'center_lng' => 120.3675,
            'color' => '#f39c12',
            'is_active' => true,
        ]);

        // Create sample alerts with validation workflow
        Alert::create([
            'latitude' => 16.6180,
            'longitude' => 120.3180,
            'description' => 'Vehicle collision on Quezon Avenue, San Fernando',
            'severity' => 'high',
            'status' => 'pending_validation',
            'validation_status' => 'pending',
            'alert_timestamp' => now()->subMinutes(5),
            'citizen_name' => 'Juan Dela Cruz',
            'citizen_phone' => '+639123456789',
            'image_path' => 'accident-images/sample1.jpg', // Placeholder
        ]);

        Alert::create([
            'latitude' => 16.5350,
            'longitude' => 120.3380,
            'description' => 'Minor fender bender near Bauang Beach Resort',
            'severity' => 'low',
            'status' => 'validated',
            'validation_status' => 'validated',
            'alert_timestamp' => now()->subMinutes(15),
            'citizen_name' => 'Maria Santos',
            'citizen_phone' => '+639987654321',
            'validated_by' => $admin->id,
            'validated_at' => now()->subMinutes(10),
            'validation_notes' => 'Image verified - legitimate accident',
            'image_path' => 'accident-images/sample2.jpg', // Placeholder
        ]);

        Alert::create([
            'latitude' => 16.3200,
            'longitude' => 120.3650,
            'description' => 'Multi-vehicle accident at Agoo-Damortis Highway intersection',
            'severity' => 'critical',
            'status' => 'dispatched',
            'validation_status' => 'validated',
            'alert_timestamp' => now()->subMinutes(8),
            'citizen_name' => 'Pedro Garcia',
            'citizen_phone' => '+639555123456',
            'validated_by' => $admin->id,
            'validated_at' => now()->subMinutes(6),
            'validation_notes' => 'Critical accident confirmed - multiple vehicles involved',
            'responded_by' => $officer->id,
            'responded_at' => now()->subMinutes(3),
            'image_path' => 'accident-images/sample3.jpg', // Placeholder
        ]);

        Alert::create([
            'latitude' => 16.6220,
            'longitude' => 120.3220,
            'description' => 'Motorcycle accident near La Union Capitol',
            'severity' => 'medium',
            'status' => 'resolved',
            'validation_status' => 'validated',
            'alert_timestamp' => now()->subHours(1),
            'citizen_name' => 'Ana Reyes',
            'citizen_phone' => '+639777888999',
            'validated_by' => $dispatcher->id,
            'validated_at' => now()->subMinutes(55),
            'validation_notes' => 'Verified motorcycle accident',
            'responded_by' => $officer->id,
            'responded_at' => now()->subMinutes(45),
            'response_notes' => 'Resolved - minor injuries, vehicles cleared from road',
            'response_metadata' => [
                'injuries' => 'minor',
                'vehicles_towed' => 1,
                'traffic_cleared' => true,
                'hospital_transport' => false
            ],
            'image_path' => 'accident-images/sample4.jpg', // Placeholder
        ]);

        Alert::create([
            'latitude' => 16.5400,
            'longitude' => 120.3400,
            'description' => 'Tourist bus breakdown blocking Bauang coastal road',
            'severity' => 'medium',
            'status' => 'responding',
            'validation_status' => 'validated',
            'alert_timestamp' => now()->subMinutes(25),
            'citizen_name' => 'Carlos Mendoza',
            'citizen_phone' => '+639444555666',
            'validated_by' => $admin->id,
            'validated_at' => now()->subMinutes(20),
            'validation_notes' => 'Bus breakdown confirmed - blocking traffic',
            'responded_by' => $officer->id,
            'responded_at' => now()->subMinutes(15),
            'image_path' => 'accident-images/sample5.jpg', // Placeholder
        ]);

        Alert::create([
            'latitude' => 16.6100,
            'longitude' => 120.3150,
            'description' => 'Suspicious accident report - no visible damage',
            'severity' => 'low',
            'status' => 'rejected',
            'validation_status' => 'rejected',
            'alert_timestamp' => now()->subMinutes(30),
            'citizen_name' => 'Unknown Reporter',
            'validated_by' => $admin->id,
            'validated_at' => now()->subMinutes(25),
            'validation_notes' => 'Image shows no accident - false report',
            'image_path' => 'accident-images/sample6.jpg', // Placeholder
        ]);

        // Additional historical data for analytics (past 30 days)
        $historicalAlerts = [
            // Yesterday - Morning rush hour
            ['time' => now()->subDay()->setHour(8), 'severity' => 'high', 'lat' => 16.6190, 'lng' => 120.3190],
            ['time' => now()->subDay()->setHour(8)->addMinutes(15), 'severity' => 'medium', 'lat' => 16.5360, 'lng' => 120.3390],
            
            // Yesterday - Evening rush hour
            ['time' => now()->subDay()->setHour(17), 'severity' => 'high', 'lat' => 16.3210, 'lng' => 120.3660],
            ['time' => now()->subDay()->setHour(18), 'severity' => 'low', 'lat' => 16.6170, 'lng' => 120.3170],
            
            // 3 days ago
            ['time' => now()->subDays(3)->setHour(12), 'severity' => 'critical', 'lat' => 16.6200, 'lng' => 120.3200],
            ['time' => now()->subDays(3)->setHour(14), 'severity' => 'medium', 'lat' => 16.5370, 'lng' => 120.3370],
            
            // 1 week ago
            ['time' => now()->subWeek()->setHour(9), 'severity' => 'high', 'lat' => 16.3220, 'lng' => 120.3670],
            ['time' => now()->subWeek()->setHour(16), 'severity' => 'low', 'lat' => 16.6160, 'lng' => 120.3160],
            
            // 2 weeks ago
            ['time' => now()->subWeeks(2)->setHour(7), 'severity' => 'medium', 'lat' => 16.5380, 'lng' => 120.3380],
            ['time' => now()->subWeeks(2)->setHour(19), 'severity' => 'high', 'lat' => 16.6180, 'lng' => 120.3180],
        ];

        foreach ($historicalAlerts as $index => $alert) {
            $validatedAt = $alert['time']->copy()->addMinutes(rand(2, 8));
            $dispatchedAt = $validatedAt->copy()->addMinutes(rand(3, 12));
            $resolvedAt = $dispatchedAt->copy()->addMinutes(rand(15, 45));
            
            Alert::create([
                'latitude' => $alert['lat'],
                'longitude' => $alert['lng'],
                'description' => 'Historical accident report #' . ($index + 7),
                'severity' => $alert['severity'],
                'status' => 'resolved',
                'validation_status' => 'validated',
                'alert_timestamp' => $alert['time'],
                'created_at' => $alert['time'],
                'citizen_name' => 'Citizen Reporter ' . ($index + 7),
                'citizen_phone' => '+6391234567' . str_pad($index, 2, '0', STR_PAD_LEFT),
                'validated_by' => collect([$admin->id, $dispatcher->id])->random(),
                'validated_at' => $validatedAt,
                'validation_notes' => 'Historical validated report',
                'responded_by' => $officer->id,
                'responded_at' => $dispatchedAt,
                'dispatched_at' => $dispatchedAt,
                'resolved_at' => $resolvedAt,
                'response_notes' => 'Historical incident resolved',
                'image_path' => 'accident-images/historical' . ($index + 1) . '.jpg',
            ]);
        }
    }
}
