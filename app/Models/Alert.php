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
        'metadata',
        'image_path',
        'validation_status',
        'validated_by',
        'validated_at',
        'validation_notes',
        'responded_by',
        'responded_at',
        'response_notes',
        'response_metadata',
        'citizen_name',
        'citizen_phone'
    ];

    protected $casts = [
        'alert_timestamp' => 'datetime',
        'acknowledged_at' => 'datetime',
        'validated_at' => 'datetime',
        'responded_at' => 'datetime',
        'metadata' => 'array',
        'response_metadata' => 'array',
        'latitude' => 'decimal:8',
        'longitude' => 'decimal:8'
    ];

    public function acknowledgedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'acknowledged_by');
    }

    public function validatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'validated_by');
    }

    public function respondedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'responded_by');
    }

    public function scopePendingValidation($query)
    {
        return $query->where('status', 'pending_validation');
    }

    public function scopeValidated($query)
    {
        return $query->where('status', 'validated');
    }

    public function scopeDispatched($query)
    {
        return $query->where('status', 'dispatched');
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
