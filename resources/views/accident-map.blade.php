<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Accident Monitoring Map</title>
    
    <!-- Leaflet CSS -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f5f5f5;
        }
        
        .header {
            background: #2c3e50;
            color: white;
            padding: 1rem;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        .header h1 {
            font-size: 1.5rem;
            font-weight: 600;
        }
        
        .map-container {
            height: calc(100vh - 80px);
            position: relative;
        }
        
        #map {
            height: 100%;
            width: 100%;
        }
        
        .alert-panel {
            position: absolute;
            top: 20px;
            right: 20px;
            background: white;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
            width: 300px;
            max-height: 400px;
            overflow-y: auto;
            z-index: 1000;
        }
        
        .alert-header {
            background: #34495e;
            color: white;
            padding: 1rem;
            border-radius: 8px 8px 0 0;
            font-weight: 600;
        }
        
        .alert-item {
            padding: 1rem;
            border-bottom: 1px solid #eee;
            cursor: pointer;
            transition: background-color 0.2s;
        }
        
        .alert-item:hover {
            background: #f8f9fa;
        }
        
        .alert-item:last-child {
            border-bottom: none;
        }
        
        .alert-severity {
            display: inline-block;
            padding: 0.25rem 0.5rem;
            border-radius: 4px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            margin-bottom: 0.5rem;
        }
        
        .severity-low { background: #d4edda; color: #155724; }
        .severity-medium { background: #fff3cd; color: #856404; }
        .severity-high { background: #f8d7da; color: #721c24; }
        .severity-critical { background: #721c24; color: white; }
        
        .alert-description {
            font-size: 0.9rem;
            margin-bottom: 0.5rem;
        }
        
        .alert-time {
            font-size: 0.8rem;
            color: #666;
        }
        
        .status-indicator {
            position: absolute;
            top: 20px;
            left: 20px;
            background: white;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            z-index: 1000;
        }
        
        .status-dot {
            display: inline-block;
            width: 8px;
            height: 8px;
            border-radius: 50%;
            margin-right: 0.5rem;
            animation: pulse 2s infinite;
        }
        
        .status-connected { background: #28a745; }
        .status-disconnected { background: #dc3545; }
        
        @keyframes pulse {
            0% { opacity: 1; }
            50% { opacity: 0.5; }
            100% { opacity: 1; }
        }
        
        .custom-marker {
            background: #e74c3c;
            border: 3px solid white;
            border-radius: 50%;
            box-shadow: 0 2px 8px rgba(0,0,0,0.3);
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>🚨 Accident Monitoring Dashboard</h1>
    </div>
    
    <div class="map-container">
        <div id="map"></div>
        
        <div class="status-indicator">
            <span class="status-dot status-connected" id="statusDot"></span>
            <span id="statusText">Connected</span>
        </div>
        
        <div class="alert-panel">
            <div class="alert-header">
                Recent Alerts (<span id="alertCount">0</span>)
            </div>
            <div id="alertList">
                <div style="padding: 2rem; text-align: center; color: #666;">
                    No alerts yet
                </div>
            </div>
        </div>
    </div>

    <!-- Leaflet JS -->
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    
    <script>
        class AccidentMap {
            constructor() {
                this.map = null;
                this.alerts = new Map();
                this.markers = new Map();
                this.isConnected = true;
                
                this.init();
                this.startRealTimeUpdates();
            }
            
            init() {
                // Initialize map centered on New York (adjust coordinates as needed)
                this.map = L.map('map').setView([40.7128, -74.0060], 12);
                
                // Add OpenStreetMap tiles
                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    attribution: '© OpenStreetMap contributors',
                    maxZoom: 19
                }).addTo(this.map);
                
                // Load existing alerts
                this.loadAlerts();
            }
            
            async loadAlerts() {
                try {
                    const response = await fetch('/accident-map/alerts');
                    const alerts = await response.json();
                    
                    alerts.forEach(alert => {
                        this.addAlert(alert);
                    });
                } catch (error) {
                    console.error('Failed to load alerts:', error);
                }
            }
            
            addAlert(alert) {
                // Store alert
                this.alerts.set(alert.id, alert);
                
                // Create marker
                const marker = L.circleMarker([alert.latitude, alert.longitude], {
                    radius: this.getMarkerSize(alert.severity),
                    fillColor: this.getSeverityColor(alert.severity),
                    color: 'white',
                    weight: 2,
                    opacity: 1,
                    fillOpacity: 0.8
                }).addTo(this.map);
                
                // Add popup
                marker.bindPopup(`
                    <div>
                        <strong>${alert.description}</strong><br>
                        <span class="alert-severity severity-${alert.severity}">${alert.severity}</span><br>
                        <small>${new Date(alert.timestamp).toLocaleString()}</small>
                    </div>
                `);
                
                this.markers.set(alert.id, marker);
                
                // Update UI
                this.updateAlertPanel();
                this.animateNewAlert(marker);
            }
            
            getMarkerSize(severity) {
                const sizes = {
                    low: 8,
                    medium: 12,
                    high: 16,
                    critical: 20
                };
                return sizes[severity] || 12;
            }
            
            getSeverityColor(severity) {
                const colors = {
                    low: '#28a745',
                    medium: '#ffc107',
                    high: '#fd7e14',
                    critical: '#dc3545'
                };
                return colors[severity] || '#ffc107';
            }
            
            animateNewAlert(marker) {
                // Pulse animation for new alerts
                let pulseCount = 0;
                const pulseInterval = setInterval(() => {
                    marker.setRadius(marker.getRadius() * 1.5);
                    setTimeout(() => {
                        marker.setRadius(marker.getRadius() / 1.5);
                    }, 300);
                    
                    pulseCount++;
                    if (pulseCount >= 3) {
                        clearInterval(pulseInterval);
                    }
                }, 600);
            }
            
            updateAlertPanel() {
                const alertList = document.getElementById('alertList');
                const alertCount = document.getElementById('alertCount');
                
                alertCount.textContent = this.alerts.size;
                
                if (this.alerts.size === 0) {
                    alertList.innerHTML = '<div style="padding: 2rem; text-align: center; color: #666;">No alerts yet</div>';
                    return;
                }
                
                const sortedAlerts = Array.from(this.alerts.values())
                    .sort((a, b) => new Date(b.timestamp) - new Date(a.timestamp));
                
                alertList.innerHTML = sortedAlerts.map(alert => `
                    <div class="alert-item" onclick="window.accidentMap.focusAlert('${alert.id}')">
                        <div class="alert-severity severity-${alert.severity}">${alert.severity}</div>
                        <div class="alert-description">${alert.description}</div>
                        <div class="alert-time">${new Date(alert.timestamp).toLocaleString()}</div>
                    </div>
                `).join('');
            }
            
            focusAlert(alertId) {
                const alert = this.alerts.get(alertId);
                const marker = this.markers.get(alertId);
                
                if (alert && marker) {
                    this.map.setView([alert.latitude, alert.longitude], 16);
                    marker.openPopup();
                }
            }
            
            startRealTimeUpdates() {
                // Simulate real-time updates (in production, use WebSockets or Server-Sent Events)
                setInterval(() => {
                    this.checkForNewAlerts();
                }, 5000);
                
                // Update connection status
                this.updateConnectionStatus();
            }
            
            async checkForNewAlerts() {
                try {
                    const response = await fetch('/accident-map/alerts');
                    const alerts = await response.json();
                    
                    alerts.forEach(alert => {
                        if (!this.alerts.has(alert.id)) {
                            this.addAlert(alert);
                        }
                    });
                    
                    this.setConnectionStatus(true);
                } catch (error) {
                    console.error('Failed to check for alerts:', error);
                    this.setConnectionStatus(false);
                }
            }
            
            setConnectionStatus(connected) {
                this.isConnected = connected;
                this.updateConnectionStatus();
            }
            
            updateConnectionStatus() {
                const statusDot = document.getElementById('statusDot');
                const statusText = document.getElementById('statusText');
                
                if (this.isConnected) {
                    statusDot.className = 'status-dot status-connected';
                    statusText.textContent = 'Connected';
                } else {
                    statusDot.className = 'status-dot status-disconnected';
                    statusText.textContent = 'Disconnected';
                }
            }
        }
        
        // Initialize the map when page loads
        document.addEventListener('DOMContentLoaded', () => {
            window.accidentMap = new AccidentMap();
        });
    </script>
</body>
</html>