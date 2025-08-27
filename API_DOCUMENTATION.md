# Accident Monitoring System API Documentation

## Overview
This system provides real-time accident monitoring capabilities for town officers with WebSocket support, geofencing, and comprehensive alert management.

## Authentication
All web routes require authentication except the mobile API endpoint. Users must have `officer`, `dispatcher`, or `admin` role.

## Mobile App API

### Submit Accident Alert
**POST** `/api/accident-alert`

Submit a new accident report from mobile devices.

**Request Body:**
```json
{
  "latitude": 16.6180,
  "longitude": 120.3180,
  "description": "Vehicle collision on Quezon Avenue, San Fernando",
  "severity": "high",
  "timestamp": "2025-08-27T08:30:00Z",
  "metadata": {
    "reporter_id": "mobile_user_123",
    "photos": ["photo1.jpg", "photo2.jpg"]
  }
}
```

**Response:**
```json
{
  "success": true,
  "message": "Alert received successfully",
  "alert": {
    "id": 1,
    "latitude": 16.6180,
    "longitude": 120.3180,
    "description": "Vehicle collision on Quezon Avenue, San Fernando",
    "severity": "high",
    "status": "active",
    "alert_timestamp": "2025-08-27T08:30:00Z",
    "created_at": "2025-08-27T08:30:05Z"
  }
}
```

## Web Dashboard API

### Get Alerts
**GET** `/accident-map/alerts`

Retrieve current alerts with optional filtering.

**Query Parameters:**
- `status` - Filter by status (active, acknowledged, resolved, dismissed)
- `severity` - Filter by severity (low, medium, high, critical)
- `lat`, `lng`, `radius` - Filter by geographic radius (km)

### Update Alert Status
**PATCH** `/accident-map/alerts/{id}`

Update alert status (acknowledge, resolve, dismiss).

**Request Body:**
```json
{
  "status": "acknowledged",
  "notes": "Officer dispatched to scene"
}
```

### Monitoring Zones

#### Get Zones
**GET** `/accident-map/zones`

#### Create Zone
**POST** `/accident-map/zones`

```json
{
  "name": "San Fernando City Center",
  "description": "Main commercial and government district of La Union",
  "coordinates": [[[120.3150, 16.6150], [120.3250, 16.6150], [120.3250, 16.6250], [120.3150, 16.6250], [120.3150, 16.6150]]],
  "center_lat": 16.6200,
  "center_lng": 120.3200,
  "color": "#e74c3c"
}
```

#### Update Zone
**PATCH** `/accident-map/zones/{id}`

#### Delete Zone
**DELETE** `/accident-map/zones/{id}`

## WebSocket Events

### Channel: `accident-alerts`

#### Event: `alert.received`
Broadcasted when new accident alert is received.

```json
{
  "id": 1,
  "latitude": 16.6180,
  "longitude": 120.3180,
  "description": "Vehicle collision on Quezon Avenue, San Fernando",
  "severity": "high",
  "status": "active",
  "alert_timestamp": "2025-08-27T08:30:00Z"
}
```

## User Roles

- **Admin**: Full access to all features
- **Officer**: Can view and manage alerts, create monitoring zones
- **Dispatcher**: Can view and acknowledge alerts

## Sample Users (Development)

- **Admin**: admin@townhall.gov / password
- **Officer**: officer@townhall.gov / password  
- **Dispatcher**: dispatcher@townhall.gov / password

## Setup Instructions

1. **Install Dependencies:**
   ```bash
   composer install
   npm install && npm run build
   ```

2. **Database Setup:**
   ```bash
   php artisan migrate
   php artisan db:seed --class=AccidentMapSeeder
   ```

3. **Configure Broadcasting:**
   - Update `.env` with your Pusher credentials
   - Or use Laravel WebSockets for self-hosted solution

4. **Start Services:**
   ```bash
   php artisan serve
   php artisan queue:work  # For broadcasting
   ```

## Production Considerations

1. **Security:**
   - Implement API rate limiting
   - Add API key authentication for mobile apps
   - Use HTTPS for all communications

2. **Performance:**
   - Add database indexes for geographic queries
   - Implement caching for monitoring zones
   - Use Redis for WebSocket scaling

3. **Monitoring:**
   - Add logging for all alert activities
   - Implement health checks for real-time connections
   - Monitor alert response times

4. **Backup:**
   - Regular database backups
   - Archive resolved alerts after retention period