<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Accident Monitoring Map</title>
    
    <!-- Leaflet CSS -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <!-- Leaflet Draw CSS -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/leaflet.draw/1.0.4/leaflet.draw.css" />
    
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
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .header h1 {
            font-size: 1.5rem;
            font-weight: 600;
        }
        
        .header-controls {
            display: flex;
            gap: 1rem;
            align-items: center;
        }
        
        .user-info {
            font-size: 0.9rem;
            opacity: 0.9;
        }
        
        .btn {
            padding: 0.5rem 1rem;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 0.9rem;
            transition: background-color 0.2s;
        }
        
        .btn-primary {
            background: #3498db;
            color: white;
        }
        
        .btn-primary:hover {
            background: #2980b9;
        }
        
        .btn-success {
            background: #27ae60;
            color: white;
        }
        
        .btn-warning {
            background: #f39c12;
            color: white;
        }
        
        .btn-danger {
            background: #e74c3c;
            color: white;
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
            width: 350px;
            max-height: 500px;
            overflow-y: auto;
            z-index: 1000;
        }
        
        .zone-panel {
            position: absolute;
            top: 20px;
            left: 300px;
            background: white;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
            width: 300px;
            max-height: 400px;
            overflow-y: auto;
            z-index: 1000;
            display: none;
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
            position: relative;
        }
        
        .alert-item:hover {
            background: #f8f9fa;
        }
        
        .alert-item:last-child {
            border-bottom: none;
        }
        
        .alert-actions {
            display: flex;
            gap: 0.5rem;
            margin-top: 0.5rem;
        }
        
        .alert-actions .btn {
            padding: 0.25rem 0.5rem;
            font-size: 0.8rem;
        }
        
        .alert-status {
            position: absolute;
            top: 0.5rem;
            right: 0.5rem;
            padding: 0.25rem 0.5rem;
            border-radius: 12px;
            font-size: 0.7rem;
            font-weight: 600;
        }
        
        .status-pending-validation { background: #e67e22; color: white; }
        .status-validated { background: #27ae60; color: white; }
        .status-rejected { background: #e74c3c; color: white; }
        .status-dispatched { background: #3498db; color: white; }
        .status-responding { background: #9b59b6; color: white; }
        .status-resolved { background: #2c3e50; color: white; }
        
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
        <h1>🔍 Accident Validation Dashboard</h1>
        <div class="header-controls">
            <div class="user-info">
                Welcome, {{ auth()->user()->name }} ({{ ucfirst(auth()->user()->role) }})
            </div>
            <a href="{{ route('analytics.dashboard') }}" class="btn btn-success">📊 Analytics</a>
            <button class="btn btn-primary" onclick="toggleZonePanel()">Manage Zones</button>
            <form method="POST" action="{{ route('logout') }}" style="display: inline;">
                @csrf
                <button type="submit" class="btn btn-danger">Logout</button>
            </form>
        </div>
    </div>
    
    <div class="map-container">
        <div id="map"></div>
        
        <div class="status-indicator">
            <span class="status-dot status-connected" id="statusDot"></span>
            <span id="statusText">Connected</span>
        </div>
        
        <div class="alert-panel">
            <div class="alert-header">
                Pending Validation (<span id="alertCount">0</span>)
                <div style="float: right; font-size: 0.8rem;">
                    <button class="btn btn-primary" onclick="filterAlerts('pending_validation')" style="padding: 0.25rem 0.5rem;">Pending</button>
                    <button class="btn btn-success" onclick="filterAlerts('validated')" style="padding: 0.25rem 0.5rem;">Validated</button>
                    <button class="btn btn-danger" onclick="filterAlerts('rejected')" style="padding: 0.25rem 0.5rem;">Rejected</button>
                </div>
            </div>
            <div id="alertList">
                <div style="padding: 2rem; text-align: center; color: #666;">
                    Loading alerts...
                </div>
            </div>
        </div>
        
        <div class="zone-panel" id="zonePanel">
            <div class="alert-header">
                Monitoring Zones
                <button class="btn btn-success" onclick="startDrawingZone()" style="float: right; padding: 0.25rem 0.5rem; font-size: 0.8rem;">Add Zone</button>
            </div>
            <div id="zoneList">
                <div style="padding: 2rem; text-align: center; color: #666;">
                    Loading zones...
                </div>
            </div>
        </div>
    </div>

    <!-- Leaflet JS -->
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <!-- Leaflet Draw JS -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/leaflet.draw/1.0.4/leaflet.draw.js"></script>
    <!-- Pusher JS for real-time updates -->
    <script src="https://js.pusher.com/8.2.0/pusher.min.js"></script>
    
    <script>
        class AccidentMap {
            constructor() {
                this.map = null;
                this.alerts = new Map();
                this.markers = new Map();
                this.zones = new Map();
                this.zoneMarkers = new Map();
                this.isConnected = true;
                this.drawControl = null;
                this.drawnItems = null;
                
                this.init();
                this.setupWebSocket();
                this.loadData();
            }
            
            init() {
                // Initialize map centered on La Union, Philippines
                this.map = L.map('map').setView([16.6200, 120.3200], 11);
                
                // Add OpenStreetMap tiles
                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    attribution: '© OpenStreetMap contributors',
                    maxZoom: 19
                }).addTo(this.map);
                
                // Initialize drawing controls
                this.drawnItems = new L.FeatureGroup();
                this.map.addLayer(this.drawnItems);
                
                this.drawControl = new L.Control.Draw({
                    position: 'topleft',
                    draw: {
                        polygon: true,
                        polyline: false,
                        rectangle: false,
                        circle: false,
                        marker: false,
                        circlemarker: false
                    },
                    edit: {
                        featureGroup: this.drawnItems,
                        remove: true
                    }
                });
                
                // Handle drawing events
                this.map.on(L.Draw.Event.CREATED, (e) => {
                    this.handleZoneCreated(e);
                });
            }
            
            setupWebSocket() {
                // Initialize Pusher for real-time updates
                try {
                    const pusher = new Pusher('your-pusher-key', {
                        cluster: 'your-cluster'
                    });
                    
                    const channel = pusher.subscribe('accident-alerts');
                    channel.bind('alert.received', (data) => {
                        this.addAlert(data);
                        this.showNotification('New accident alert received!', 'warning');
                    });
                    
                    this.setConnectionStatus(true);
                } catch (error) {
                    console.warn('WebSocket connection failed, falling back to polling');
                    this.startPolling();
                }
            }
            
            startPolling() {
                setInterval(() => {
                    this.checkForNewAlerts();
                }, 5000);
            }
            
            async loadData() {
                await Promise.all([
                    this.loadAlerts(),
                    this.loadMonitoringZones()
                ]);
            }
            
            async loadAlerts() {
                try {
                    const response = await fetch('/validation-dashboard/alerts', {
                        headers: {
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                        }
                    });
                    const alerts = await response.json();
                    
                    alerts.forEach(alert => {
                        this.addAlert(alert);
                    });
                } catch (error) {
                    console.error('Failed to load alerts:', error);
                }
            }
            
            async loadMonitoringZones() {
                try {
                    const response = await fetch('/accident-map/zones', {
                        headers: {
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                        }
                    });
                    const zones = await response.json();
                    
                    zones.forEach(zone => {
                        this.addMonitoringZone(zone);
                    });
                    
                    this.updateZonePanel();
                } catch (error) {
                    console.error('Failed to load monitoring zones:', error);
                }
            }
            
            addAlert(alert) {
                if (this.alerts.has(alert.id)) {
                    // Update existing alert
                    this.alerts.set(alert.id, alert);
                    this.updateAlertPanel();
                    return;
                }
                
                // Store alert
                this.alerts.set(alert.id, alert);
                
                // Create marker
                const marker = L.circleMarker([alert.latitude, alert.longitude], {
                    radius: this.getMarkerSize(alert.severity),
                    fillColor: this.getSeverityColor(alert.severity),
                    color: this.getStatusColor(alert.status),
                    weight: 3,
                    opacity: 1,
                    fillOpacity: 0.8
                }).addTo(this.map);
                
                // Add popup with actions
                const popupContent = this.createAlertPopup(alert);
                marker.bindPopup(popupContent);
                
                this.markers.set(alert.id, marker);
                
                // Update UI
                this.updateAlertPanel();
                
                // Animate new alerts
                if (alert.status === 'active') {
                    this.animateNewAlert(marker);
                }
            }
            
            createAlertPopup(alert) {
                const validatedBy = alert.validated_by ? 
                    `<br><small>Validated by: ${alert.validated_by.name}</small>` : '';
                const respondedBy = alert.responded_by ? 
                    `<br><small>Responded by: ${alert.responded_by.name}</small>` : '';
                
                return `
                    <div style="min-width: 250px;">
                        <strong>${alert.description}</strong><br>
                        <span class="alert-severity severity-${alert.severity}">${alert.severity}</span>
                        <span class="alert-status status-${alert.status}">${alert.status}</span><br>
                        <small>Reported: ${new Date(alert.alert_timestamp).toLocaleString()}</small><br>
                        <small>Citizen: ${alert.citizen_name || 'Anonymous'}</small>
                        ${alert.citizen_phone ? `<br><small>Phone: ${alert.citizen_phone}</small>` : ''}
                        ${validatedBy}
                        ${respondedBy}
                        ${alert.validation_notes ? `<br><small>Validation Notes: ${alert.validation_notes}</small>` : ''}
                        ${alert.image_url ? `<br><img src="${alert.image_url}" style="max-width: 200px; margin-top: 10px;" onclick="window.open('${alert.image_url}', '_blank')">` : ''}
                        <div style="margin-top: 10px;">
                            ${alert.status === 'pending_validation' ? 
                                `<button onclick="window.accidentMap.validateAlert(${alert.id}, 'validate')" class="btn btn-success" style="margin-right: 5px;">Validate</button>
                                 <button onclick="window.accidentMap.validateAlert(${alert.id}, 'reject')" class="btn btn-danger">Reject</button>` : ''}
                            ${alert.image_url ? `<br><button onclick="window.open('${alert.image_url}', '_blank')" class="btn btn-primary" style="margin-top: 5px;">View Full Image</button>` : ''}
                        </div>
                    </div>
                `;
            }
            
            addMonitoringZone(zone) {
                this.zones.set(zone.id, zone);
                
                if (zone.coordinates && zone.coordinates.length > 0) {
                    const polygon = L.polygon(zone.coordinates[0], {
                        color: zone.color,
                        fillColor: zone.color,
                        fillOpacity: 0.2,
                        weight: 2
                    }).addTo(this.map);
                    
                    polygon.bindPopup(`
                        <div>
                            <strong>${zone.name}</strong><br>
                            ${zone.description || ''}<br>
                            <button onclick="window.accidentMap.editZone(${zone.id})" class="btn btn-primary">Edit</button>
                            <button onclick="window.accidentMap.deleteZone(${zone.id})" class="btn btn-danger">Delete</button>
                        </div>
                    `);
                    
                    this.zoneMarkers.set(zone.id, polygon);
                }
            }
            
            async validateAlert(alertId, action) {
                try {
                    const notes = action === 'reject' ? 
                        prompt('Add rejection reason:') : 
                        prompt('Add validation notes (optional):');
                    
                    if (action === 'reject' && !notes) {
                        this.showNotification('Rejection reason is required', 'error');
                        return;
                    }
                    
                    const response = await fetch(`/validation-dashboard/alerts/${alertId}/validate`, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                        },
                        body: JSON.stringify({ action, notes })
                    });
                    
                    const result = await response.json();
                    
                    if (result.success) {
                        this.addAlert(result.alert); // Update the alert
                        this.showNotification(result.message, 'success');
                        
                        // Remove from pending list if validated/rejected
                        if (action === 'validate' || action === 'reject') {
                            this.loadAlerts(); // Refresh the list
                        }
                    }
                } catch (error) {
                    console.error('Failed to validate alert:', error);
                    this.showNotification('Failed to validate alert', 'error');
                }
            }

            async filterAlerts(status) {
                try {
                    const response = await fetch(`/validation-dashboard/alerts?status=${status}`, {
                        headers: {
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                        }
                    });
                    const alerts = await response.json();
                    
                    // Clear existing alerts
                    this.alerts.clear();
                    this.markers.forEach(marker => this.map.removeLayer(marker));
                    this.markers.clear();
                    
                    // Add filtered alerts
                    alerts.forEach(alert => {
                        this.addAlert(alert);
                    });
                } catch (error) {
                    console.error('Failed to filter alerts:', error);
                }
            }
            
            handleZoneCreated(e) {
                const layer = e.layer;
                const coordinates = layer.getLatLngs()[0].map(latlng => [latlng.lng, latlng.lat]);
                const bounds = layer.getBounds();
                const center = bounds.getCenter();
                
                const name = prompt('Enter zone name:');
                if (!name) return;
                
                const description = prompt('Enter zone description (optional):') || '';
                
                this.createMonitoringZone({
                    name,
                    description,
                    coordinates: [coordinates],
                    center_lat: center.lat,
                    center_lng: center.lng,
                    color: '#3498db'
                });
            }
            
            async createMonitoringZone(zoneData) {
                try {
                    const response = await fetch('/accident-map/zones', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                        },
                        body: JSON.stringify(zoneData)
                    });
                    
                    const result = await response.json();
                    
                    if (result.success) {
                        this.addMonitoringZone(result.zone);
                        this.updateZonePanel();
                        this.showNotification('Monitoring zone created successfully', 'success');
                    }
                } catch (error) {
                    console.error('Failed to create zone:', error);
                    this.showNotification('Failed to create monitoring zone', 'error');
                }
            }
            
            async deleteZone(zoneId) {
                if (!confirm('Are you sure you want to delete this monitoring zone?')) return;
                
                try {
                    const response = await fetch(`/accident-map/zones/${zoneId}`, {
                        method: 'DELETE',
                        headers: {
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                        }
                    });
                    
                    const result = await response.json();
                    
                    if (result.success) {
                        const marker = this.zoneMarkers.get(zoneId);
                        if (marker) {
                            this.map.removeLayer(marker);
                            this.zoneMarkers.delete(zoneId);
                        }
                        this.zones.delete(zoneId);
                        this.updateZonePanel();
                        this.showNotification('Monitoring zone deleted successfully', 'success');
                    }
                } catch (error) {
                    console.error('Failed to delete zone:', error);
                    this.showNotification('Failed to delete monitoring zone', 'error');
                }
            }
            
            getMarkerSize(severity) {
                const sizes = { low: 8, medium: 12, high: 16, critical: 20 };
                return sizes[severity] || 12;
            }
            
            getSeverityColor(severity) {
                const colors = {
                    low: '#27ae60',
                    medium: '#f39c12',
                    high: '#e67e22',
                    critical: '#e74c3c'
                };
                return colors[severity] || '#f39c12';
            }
            
            getStatusColor(status) {
                const colors = {
                    active: '#e74c3c',
                    acknowledged: '#f39c12',
                    resolved: '#27ae60',
                    dismissed: '#95a5a6'
                };
                return colors[status] || '#e74c3c';
            }
            
            animateNewAlert(marker) {
                let pulseCount = 0;
                const originalRadius = marker.getRadius();
                const pulseInterval = setInterval(() => {
                    marker.setRadius(originalRadius * 1.5);
                    setTimeout(() => {
                        marker.setRadius(originalRadius);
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
                
                const alerts = Array.from(this.alerts.values());
                
                alertCount.textContent = alerts.length;
                
                if (alerts.length === 0) {
                    alertList.innerHTML = '<div style="padding: 2rem; text-align: center; color: #666;">No alerts to display</div>';
                    return;
                }
                
                const sortedAlerts = alerts
                    .sort((a, b) => new Date(b.alert_timestamp) - new Date(a.alert_timestamp));
                
                alertList.innerHTML = sortedAlerts.map(alert => `
                    <div class="alert-item" onclick="window.accidentMap.focusAlert(${alert.id})">
                        <div class="alert-status status-${alert.status.replace('_', '-')}">${alert.status.replace('_', ' ')}</div>
                        <div class="alert-severity severity-${alert.severity}">${alert.severity}</div>
                        <div class="alert-description">${alert.description}</div>
                        <div style="font-size: 0.8rem; color: #666; margin-top: 0.25rem;">
                            Citizen: ${alert.citizen_name || 'Anonymous'}
                        </div>
                        <div class="alert-time">${new Date(alert.alert_timestamp).toLocaleString()}</div>
                        ${alert.image_url ? '<div style="font-size: 0.8rem; color: #3498db;">📷 Has Image</div>' : ''}
                        <div class="alert-actions">
                            ${alert.status === 'pending_validation' ? 
                                `<button onclick="event.stopPropagation(); window.accidentMap.validateAlert(${alert.id}, 'validate')" class="btn btn-success">Validate</button>
                                 <button onclick="event.stopPropagation(); window.accidentMap.validateAlert(${alert.id}, 'reject')" class="btn btn-danger">Reject</button>` : ''}
                            ${alert.image_url ? `<button onclick="event.stopPropagation(); window.open('${alert.image_url}', '_blank')" class="btn btn-primary">View Image</button>` : ''}
                        </div>
                    </div>
                `).join('');
            }
            
            updateZonePanel() {
                const zoneList = document.getElementById('zoneList');
                const zones = Array.from(this.zones.values());
                
                if (zones.length === 0) {
                    zoneList.innerHTML = '<div style="padding: 2rem; text-align: center; color: #666;">No monitoring zones</div>';
                    return;
                }
                
                zoneList.innerHTML = zones.map(zone => `
                    <div class="alert-item" onclick="window.accidentMap.focusZone(${zone.id})">
                        <div style="display: flex; align-items: center;">
                            <div style="width: 20px; height: 20px; background: ${zone.color}; border-radius: 3px; margin-right: 10px;"></div>
                            <div>
                                <strong>${zone.name}</strong><br>
                                <small>${zone.description || 'No description'}</small>
                            </div>
                        </div>
                        <div class="alert-actions">
                            <button onclick="event.stopPropagation(); window.accidentMap.deleteZone(${zone.id})" class="btn btn-danger">Delete</button>
                        </div>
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
            
            focusZone(zoneId) {
                const zone = this.zones.get(zoneId);
                if (zone) {
                    this.map.setView([zone.center_lat, zone.center_lng], 14);
                }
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
            
            showNotification(message, type) {
                // Simple notification system
                const notification = document.createElement('div');
                notification.style.cssText = `
                    position: fixed;
                    top: 20px;
                    right: 20px;
                    padding: 1rem;
                    border-radius: 4px;
                    color: white;
                    z-index: 10000;
                    background: ${type === 'success' ? '#27ae60' : type === 'warning' ? '#f39c12' : '#e74c3c'};
                `;
                notification.textContent = message;
                document.body.appendChild(notification);
                
                setTimeout(() => {
                    document.body.removeChild(notification);
                }, 3000);
            }
        }
        
        // Global functions
        function toggleZonePanel() {
            const panel = document.getElementById('zonePanel');
            panel.style.display = panel.style.display === 'none' ? 'block' : 'none';
        }
        
        function startDrawingZone() {
            if (window.accidentMap.drawControl) {
                window.accidentMap.map.addControl(window.accidentMap.drawControl);
            }
        }
        
        function filterAlerts(status) {
            window.accidentMap.filterAlerts(status);
        }
        
        // Initialize the map when page loads
        document.addEventListener('DOMContentLoaded', () => {
            window.accidentMap = new AccidentMap();
        });
    </script>
</body>
</html>