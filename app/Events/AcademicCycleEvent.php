<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class AcademicCycleEvent implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $response;
    public $student_id;

    public function __construct($response, $student_id)
    {
        $this->student_id = $student_id;
        $this->response = $response;
    }

    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('App.Models.User.' . $this->student_id)
        ];
    }

    public function broadcastAs(): string
    {
        return 'cycle.ended';
    }

    public function broadcastWith(): array
    {
        return [
            'response' => $this->response,
            'type' => 'cycle_end',
        ];
    }
}
