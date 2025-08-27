<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Alert extends Model
{
    protected $fillable = [
        'latitude',
        'longitude',
        'description',
        'severity',
        'status',
        'alert_timestamp',
        'acknowledged_by',
        'acknowledged_at',
        'notes',
        'metadata'
    ];

    protected $casts = [
        'alert_timestamp' => 'datetime',
        'acknowledged_at' => 'datetime',
        'metadata' => 'array',
        'latitude' => 'decimal:8',
        'longitude' => 'decimal:8'
    ];

    public function acknowledgedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'acknowledged_by');
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public function scopeBySeverity($query, $severity)
    {
        return $query->where('severity', $severity);
    }

    public function scopeInRadius($query, $lat, $lng, $radiusKm)
    {
        $earthRadius = 6371; // Earth's radius in kilometers
        
        return $query->selectRaw("
            *, (
                {$earthRadius} * acos(
                    cos(radians(?)) * 
                    cos(radians(latitude)) * 
                    cos(radians(longitude) - radians(?)) + 
                    sin(radians(?)) * 
                    sin(radians(latitude))
                )
            ) AS distance
        ", [$lat, $lng, $lat])
        ->having('distance', '<=', $radiusKm)
        ->orderBy('distance');
    }
}
