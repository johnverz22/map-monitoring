<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Analytics Dashboard - Accident Validation System</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script src="https://unpkg.com/leaflet.heat@0.2.0/dist/leaflet-heat.js"></script>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <style>
        #heatmap {
            min-height: 320px !important;
            max-height: 320px !important;
            z-index: 1;
        }
        #heatmap .leaflet-container {
            height: 100% !important;
            width: 100% !important;
        }
        
        /* Fix chart container sizing */
        .h-80 {
            height: 20rem !important;
            max-height: 20rem !important;
            overflow: hidden;
        }
        
        canvas {
            max-height: 100% !important;
            width: 100% !important;
        }
        
        /* Prevent infinite stretching */
        .relative {
            position: relative !important;
        }
    </style>
</head>
<body class="bg-gray-100">
    <!-- Navigation -->
    <nav class="bg-blue-600 text-white p-4">
        <div class="container mx-auto flex justify-between items-center">
            <div class="flex items-center space-x-4">
                <h1 class="text-xl font-bold">📊 Analytics Dashboard</h1>
                <span class="text-blue-200">Infrastructure Decision Support</span>
            </div>
            <div class="flex items-center space-x-4">
                <a href="{{ route('validation-dashboard') }}" class="bg-blue-500 hover:bg-blue-700 px-4 py-2 rounded">
                    ← Back to Validation
                </a>
                <span class="text-blue-200">{{ auth()->user()->name }}</span>
                <form method="POST" action="{{ route('logout') }}" class="inline">
                    @csrf
                    <button type="submit" class="bg-red-500 hover:bg-red-700 px-4 py-2 rounded">Logout</button>
                </form>
            </div>
        </div>
    </nav>

    <div class="container mx-auto p-6">
        <!-- Key Metrics Cards -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
            <div class="bg-white rounded-lg shadow p-6">
                <div class="flex items-center">
                    <div class="p-3 rounded-full bg-blue-100 text-blue-600">
                        📋
                    </div>
                    <div class="ml-4">
                        <p class="text-sm font-medium text-gray-600">Total Reports</p>
                        <p class="text-2xl font-semibold text-gray-900">{{ $totalAlerts }}</p>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-lg shadow p-6">
                <div class="flex items-center">
                    <div class="p-3 rounded-full bg-green-100 text-green-600">
                        ✅
                    </div>
                    <div class="ml-4">
                        <p class="text-sm font-medium text-gray-600">Validated</p>
                        <p class="text-2xl font-semibold text-gray-900">{{ $validatedAlerts }}</p>
                        <p class="text-xs text-gray-500">{{ $totalAlerts > 0 ? round(($validatedAlerts / $totalAlerts) * 100, 1) : 0 }}% accuracy</p>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-lg shadow p-6">
                <div class="flex items-center">
                    <div class="p-3 rounded-full bg-yellow-100 text-yellow-600">
                        ⏱️
                    </div>
                    <div class="ml-4">
                        <p class="text-sm font-medium text-gray-600">Avg Response Time</p>
                        <p class="text-2xl font-semibold text-gray-900">{{ $avgResponseTime ? round($avgResponseTime, 1) : 0 }}m</p>
                        <p class="text-xs text-gray-500">Validation to Dispatch</p>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-lg shadow p-6">
                <div class="flex items-center">
                    <div class="p-3 rounded-full bg-purple-100 text-purple-600">
                        🏁
                    </div>
                    <div class="ml-4">
                        <p class="text-sm font-medium text-gray-600">Avg Resolution Time</p>
                        <p class="text-2xl font-semibold text-gray-900">{{ $avgResolutionTime ? round($avgResolutionTime, 1) : 0 }}m</p>
                        <p class="text-xs text-gray-500">Dispatch to Resolution</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Charts Grid -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
            <!-- Accident Heatmap -->
            <div class="bg-white rounded-lg shadow p-6">
                <h3 class="text-lg font-semibold mb-4">🗺️ Accident Hotspots</h3>
                <div id="heatmap" class="h-80 bg-gray-100 rounded" style="width: 100%; height: 320px; position: relative; overflow: hidden;"></div>
                <p class="text-sm text-gray-600 mt-2">Infrastructure priority areas based on accident frequency</p>
            </div>

            <!-- Time Series -->
            <div class="bg-white rounded-lg shadow p-6">
                <h3 class="text-lg font-semibold mb-4">📈 Daily Accident Trends (30 Days)</h3>
                <div class="h-80 relative">
                    <canvas id="timeSeriesChart"></canvas>
                </div>
            </div>

            <!-- Severity Distribution -->
            <div class="bg-white rounded-lg shadow p-6">
                <h3 class="text-lg font-semibold mb-4">⚠️ Severity Distribution</h3>
                <div class="h-80 relative">
                    <canvas id="severityChart"></canvas>
                </div>
            </div>

            <!-- Hourly Patterns -->
            <div class="bg-white rounded-lg shadow p-6">
                <h3 class="text-lg font-semibold mb-4">🕐 Peak Hours Analysis</h3>
                <div class="h-80 relative">
                    <canvas id="hourlyChart"></canvas>
                </div>
                <p class="text-sm text-gray-600 mt-2">Optimal patrol scheduling insights</p>
            </div>
        </div>

        <!-- Response Time Analysis -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
            <div class="bg-white rounded-lg shadow p-6">
                <h3 class="text-lg font-semibold mb-4">⚡ Response Time by Severity</h3>
                <div class="h-80 relative">
                    <canvas id="responseTimeChart"></canvas>
                </div>
                <p class="text-sm text-gray-600 mt-2">Emergency response efficiency metrics</p>
            </div>

            <div class="bg-white rounded-lg shadow p-6">
                <h3 class="text-lg font-semibold mb-4">📊 Validation Efficiency</h3>
                <div class="h-80 relative">
                    <canvas id="validationChart"></canvas>
                </div>
                <p class="text-sm text-gray-600 mt-2">Report processing performance over time</p>
            </div>
        </div>

        <!-- Zone Analysis Table -->
        <div class="bg-white rounded-lg shadow p-6">
            <h3 class="text-lg font-semibold mb-4">🏘️ Zone Performance Analysis</h3>
            <div class="overflow-x-auto">
                <table class="min-w-full table-auto" id="zoneTable">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Zone</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Total Alerts</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">High Severity</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Avg Response Time</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Infrastructure Priority</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200" id="zoneTableBody">
                        <!-- Data loaded via JavaScript -->
                    </tbody>
                </table>
            </div>
            <p class="text-sm text-gray-600 mt-4">
                <strong>Infrastructure Recommendations:</strong> Zones with high alert frequency and slow response times should be prioritized for infrastructure improvements such as traffic signals, road widening, or emergency service stations.
            </p>
        </div>

        <!-- Infrastructure Insights -->
        <div class="bg-white rounded-lg shadow p-6 mt-6">
            <h3 class="text-lg font-semibold mb-4">🏗️ Infrastructure Decision Insights</h3>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div class="p-4 bg-red-50 rounded-lg">
                    <h4 class="font-semibold text-red-800">High Priority Areas</h4>
                    <p class="text-sm text-red-600 mt-2">Zones with >5 accidents/month and >15min response time need immediate infrastructure investment</p>
                </div>
                <div class="p-4 bg-yellow-50 rounded-lg">
                    <h4 class="font-semibold text-yellow-800">Peak Hour Optimization</h4>
                    <p class="text-sm text-yellow-600 mt-2">Deploy additional resources during 7-9 AM and 5-7 PM based on accident patterns</p>
                </div>
                <div class="p-4 bg-green-50 rounded-lg">
                    <h4 class="font-semibold text-green-800">Prevention Opportunities</h4>
                    <p class="text-sm text-green-600 mt-2">Areas with recurring low-severity incidents benefit from traffic calming measures</p>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Initialize charts and load data
        document.addEventListener('DOMContentLoaded', function() {
            loadTimeSeriesChart();
            loadSeverityChart();
            loadHourlyChart();
            loadResponseTimeChart();
            loadValidationChart();
            loadZoneAnalysis();
            loadHeatmap();
        });

        // Time Series Chart
        function loadTimeSeriesChart() {
            fetch('/analytics/time-series')
                .then(response => response.json())
                .then(data => {
                    const ctx = document.getElementById('timeSeriesChart').getContext('2d');
                    new Chart(ctx, {
                        type: 'line',
                        data: {
                            labels: data.map(d => d.date),
                            datasets: [{
                                label: 'Daily Accidents',
                                data: data.map(d => d.count),
                                borderColor: 'rgb(59, 130, 246)',
                                backgroundColor: 'rgba(59, 130, 246, 0.1)',
                                tension: 0.4
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            interaction: {
                                intersect: false,
                            },
                            plugins: {
                                legend: {
                                    display: true,
                                    position: 'top'
                                }
                            },
                            scales: {
                                y: {
                                    beginAtZero: true
                                }
                            }
                        }
                    });
                })
                .catch(error => console.error('Error loading time series data:', error));
        }

        // Severity Distribution Chart
        function loadSeverityChart() {
            fetch('/analytics/severity-distribution')
                .then(response => response.json())
                .then(data => {
                    const ctx = document.getElementById('severityChart').getContext('2d');
                    new Chart(ctx, {
                        type: 'doughnut',
                        data: {
                            labels: data.map(d => d.severity.charAt(0).toUpperCase() + d.severity.slice(1)),
                            datasets: [{
                                data: data.map(d => d.count),
                                backgroundColor: [
                                    '#ef4444', // red for critical/high
                                    '#f97316', // orange for high
                                    '#eab308', // yellow for medium
                                    '#22c55e'  // green for low
                                ]
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            plugins: {
                                legend: {
                                    position: 'bottom'
                                }
                            }
                        }
                    });
                })
                .catch(error => console.error('Error loading severity data:', error));
        }

        // Hourly Patterns Chart
        function loadHourlyChart() {
            fetch('/analytics/hourly-patterns')
                .then(response => response.json())
                .then(data => {
                    const ctx = document.getElementById('hourlyChart').getContext('2d');
                    new Chart(ctx, {
                        type: 'bar',
                        data: {
                            labels: Array.from({length: 24}, (_, i) => `${i}:00`),
                            datasets: [{
                                label: 'Accidents by Hour',
                                data: Array.from({length: 24}, (_, i) => {
                                    const found = data.find(d => d.hour === i);
                                    return found ? found.count : 0;
                                }),
                                backgroundColor: 'rgba(168, 85, 247, 0.8)'
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            plugins: {
                                legend: {
                                    display: false
                                }
                            },
                            scales: {
                                y: {
                                    beginAtZero: true
                                }
                            }
                        }
                    });
                })
                .catch(error => console.error('Error loading hourly data:', error));
        }

        // Response Time Chart
        function loadResponseTimeChart() {
            fetch('/analytics/response-time')
                .then(response => response.json())
                .then(data => {
                    const ctx = document.getElementById('responseTimeChart').getContext('2d');
                    new Chart(ctx, {
                        type: 'bar',
                        data: {
                            labels: data.map(d => d.severity.charAt(0).toUpperCase() + d.severity.slice(1)),
                            datasets: [{
                                label: 'Avg Response Time (minutes)',
                                data: data.map(d => parseFloat(d.avg_response_minutes).toFixed(1)),
                                backgroundColor: [
                                    '#ef4444', '#f97316', '#eab308', '#22c55e'
                                ]
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            scales: {
                                y: {
                                    beginAtZero: true,
                                    title: {
                                        display: true,
                                        text: 'Minutes'
                                    }
                                }
                            }
                        }
                    });
                });
        }

        // Validation Efficiency Chart
        function loadValidationChart() {
            fetch('/analytics/validation-efficiency')
                .then(response => response.json())
                .then(data => {
                    const ctx = document.getElementById('validationChart').getContext('2d');
                    new Chart(ctx, {
                        type: 'line',
                        data: {
                            labels: data.map(d => d.date),
                            datasets: [{
                                label: 'Validation Rate (%)',
                                data: data.map(d => d.total_reports > 0 ? ((d.validated_count / d.total_reports) * 100).toFixed(1) : 0),
                                borderColor: 'rgb(34, 197, 94)',
                                backgroundColor: 'rgba(34, 197, 94, 0.1)',
                                yAxisID: 'y'
                            }, {
                                label: 'Avg Validation Time (min)',
                                data: data.map(d => d.avg_validation_time_minutes ? parseFloat(d.avg_validation_time_minutes).toFixed(1) : 0),
                                borderColor: 'rgb(239, 68, 68)',
                                backgroundColor: 'rgba(239, 68, 68, 0.1)',
                                yAxisID: 'y1'
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            scales: {
                                y: {
                                    type: 'linear',
                                    display: true,
                                    position: 'left',
                                    title: {
                                        display: true,
                                        text: 'Validation Rate (%)'
                                    }
                                },
                                y1: {
                                    type: 'linear',
                                    display: true,
                                    position: 'right',
                                    title: {
                                        display: true,
                                        text: 'Time (minutes)'
                                    },
                                    grid: {
                                        drawOnChartArea: false,
                                    },
                                }
                            }
                        }
                    });
                });
        }

        // Zone Analysis Table
        function loadZoneAnalysis() {
            fetch('/analytics/zone-analysis')
                .then(response => response.json())
                .then(data => {
                    const tbody = document.getElementById('zoneTableBody');
                    tbody.innerHTML = '';
                    
                    data.forEach(zone => {
                        const priority = getPriorityLevel(zone.total_alerts, zone.avg_response_time);
                        const row = `
                            <tr>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">${zone.name}</td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">${zone.total_alerts}</td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">${zone.high_severity}</td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">${zone.avg_response_time}m</td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full ${priority.class}">
                                        ${priority.text}
                                    </span>
                                </td>
                            </tr>
                        `;
                        tbody.innerHTML += row;
                    });
                });
        }

        function getPriorityLevel(totalAlerts, avgResponseTime) {
            if (totalAlerts >= 5 && avgResponseTime > 15) {
                return { class: 'bg-red-100 text-red-800', text: 'Critical' };
            } else if (totalAlerts >= 3 || avgResponseTime > 10) {
                return { class: 'bg-yellow-100 text-yellow-800', text: 'High' };
            } else if (totalAlerts >= 1) {
                return { class: 'bg-blue-100 text-blue-800', text: 'Medium' };
            } else {
                return { class: 'bg-green-100 text-green-800', text: 'Low' };
            }
        }

        // Heatmap using OpenStreetMap and Leaflet
        function loadHeatmap() {
            fetch('/analytics/heatmap-data')
                .then(response => response.json())
                .then(data => {
                    // Initialize Leaflet map
                    const map = L.map('heatmap').setView([16.6180, 120.3180], 13);
                    
                    // Add OpenStreetMap tiles
                    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                        attribution: '© OpenStreetMap contributors',
                        maxZoom: 19
                    }).addTo(map);

                    if (data && data.length > 0) {
                        // Prepare heatmap data - Leaflet.heat expects [lat, lng, intensity]
                        const heatmapData = data.map(point => [
                            point.lat, 
                            point.lng, 
                            point.weight * 0.8 // Scale intensity
                        ]);

                        // Add heatmap layer
                        const heat = L.heatLayer(heatmapData, {
                            radius: 25,
                            blur: 15,
                            maxZoom: 17,
                            gradient: {
                                0.0: 'blue',
                                0.2: 'cyan',
                                0.4: 'lime',
                                0.6: 'yellow',
                                0.8: 'orange',
                                1.0: 'red'
                            }
                        }).addTo(map);

                        // Add markers for high-severity accidents
                        data.forEach(point => {
                            if (point.weight >= 3) { // High severity accidents
                                const marker = L.circleMarker([point.lat, point.lng], {
                                    radius: 8,
                                    fillColor: point.weight === 4 ? '#dc2626' : '#ea580c',
                                    color: '#fff',
                                    weight: 2,
                                    opacity: 1,
                                    fillOpacity: 0.8
                                }).addTo(map);
                                
                                marker.bindPopup(`
                                    <strong>Accident Hotspot</strong><br>
                                    Severity: ${point.weight === 4 ? 'Critical' : 'High'}<br>
                                    Location: ${point.lat.toFixed(4)}, ${point.lng.toFixed(4)}
                                `);
                            }
                        });
                    } else {
                        // Add a sample marker if no data
                        L.marker([16.6180, 120.3180])
                            .addTo(map)
                            .bindPopup('San Fernando, La Union<br>No accident data available')
                            .openPopup();
                    }

                    // Ensure map renders properly
                    setTimeout(() => {
                        map.invalidateSize();
                    }, 100);
                })
                .catch(error => {
                    console.error('Error loading heatmap data:', error);
                    document.getElementById('heatmap').innerHTML = 
                        '<div class="flex items-center justify-center h-full text-gray-500 bg-gray-100 rounded">' +
                        '<div class="text-center">' +
                        '<div class="text-2xl mb-2">🗺️</div>' +
                        '<div>Map data unavailable</div>' +
                        '</div></div>';
                });
        }
    </script>
</body>
</html>