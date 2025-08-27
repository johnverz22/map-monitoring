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

        // Create sample alerts within La Union monitoring zones
        Alert::create([
            'latitude' => 16.6180,
            'longitude' => 120.3180,
            'description' => 'Vehicle collision on Quezon Avenue, San Fernando',
            'severity' => 'high',
            'status' => 'active',
            'alert_timestamp' => now()->subMinutes(5),
        ]);

        Alert::create([
            'latitude' => 16.5350,
            'longitude' => 120.3380,
            'description' => 'Minor fender bender near Bauang Beach Resort',
            'severity' => 'low',
            'status' => 'acknowledged',
            'alert_timestamp' => now()->subMinutes(15),
            'acknowledged_by' => $officer->id,
            'acknowledged_at' => now()->subMinutes(10),
        ]);

        Alert::create([
            'latitude' => 16.3200,
            'longitude' => 120.3650,
            'description' => 'Multi-vehicle accident at Agoo-Damortis Highway intersection',
            'severity' => 'critical',
            'status' => 'active',
            'alert_timestamp' => now()->subMinutes(2),
        ]);

        Alert::create([
            'latitude' => 16.6220,
            'longitude' => 120.3220,
            'description' => 'Motorcycle accident near La Union Capitol',
            'severity' => 'medium',
            'status' => 'resolved',
            'alert_timestamp' => now()->subHours(1),
            'acknowledged_by' => $dispatcher->id,
            'acknowledged_at' => now()->subMinutes(50),
            'notes' => 'Resolved - minor injuries, vehicles cleared from road',
        ]);

        Alert::create([
            'latitude' => 16.5400,
            'longitude' => 120.3400,
            'description' => 'Tourist bus breakdown blocking Bauang coastal road',
            'severity' => 'medium',
            'status' => 'acknowledged',
            'alert_timestamp' => now()->subMinutes(25),
            'acknowledged_by' => $officer->id,
            'acknowledged_at' => now()->subMinutes(20),
        ]);
    }
}
