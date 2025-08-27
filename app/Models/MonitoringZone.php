<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MonitoringZone extends Model
{
    protected $fillable = [
        'name',
        'description',
        'coordinates',
        'center_lat',
        'center_lng',
        'is_active',
        'color'
    ];

    protected $casts = [
        'coordinates' => 'array',
        'center_lat' => 'decimal:8',
        'center_lng' => 'decimal:8',
        'is_active' => 'boolean'
    ];

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function isPointInside($lat, $lng)
    {
        // Simple point-in-polygon check using ray casting algorithm
        $coordinates = $this->coordinates;
        if (!isset($coordinates[0])) return false;
        
        $polygon = $coordinates[0]; // First ring of polygon
        $x = $lng;
        $y = $lat;
        $inside = false;
        
        for ($i = 0, $j = count($polygon) - 1; $i < count($polygon); $j = $i++) {
            $xi = $polygon[$i][0];
            $yi = $polygon[$i][1];
            $xj = $polygon[$j][0];
            $yj = $polygon[$j][1];
            
            if ((($yi > $y) != ($yj > $y)) && ($x < ($xj - $xi) * ($y - $yi) / ($yj - $yi) + $xi)) {
                $inside = !$inside;
            }
        }
        
        return $inside;
    }
}
