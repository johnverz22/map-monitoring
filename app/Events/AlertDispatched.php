<?php

namespace App\Events;

use App\Models\Alert;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class AlertDispatched implements ShouldBroadcast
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
        return 'alert.dispatched';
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
            'responded_by' => $this->alert->responded_by,
            'responded_at' => $this->alert->responded_at?->toISOString(),
        ];
    }
}
