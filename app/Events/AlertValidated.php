<?php

namespace App\Events;

use App\Models\Alert;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class AlertValidated implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $alert;

    public function __construct(Alert $alert)
    {
        $this->alert = $alert;
    }

    public function broadcastOn(): array
    {
        return [
            new Channel('respondent-alerts'),
        ];
    }

    public function broadcastAs(): string
    {
        return 'alert.validated';
    }

    public function broadcastWith(): array
    {
        return [
            'id' => $this->alert->id,
            'latitude' => $this->alert->latitude,
            'longitude' => $this->alert->longitude,
            'description' => $this->alert->description,
            'severity' => $this->alert->severity,
            'status' => $this->alert->status,
            'alert_timestamp' => $this->alert->alert_timestamp->toISOString(),
            'citizen_name' => $this->alert->citizen_name,
            'citizen_phone' => $this->alert->citizen_phone,
            'image_url' => $this->alert->image_path ? asset('storage/' . $this->alert->image_path) : null,
        ];
    }
}
