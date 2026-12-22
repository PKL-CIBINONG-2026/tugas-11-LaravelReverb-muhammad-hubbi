<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class UserBlocked implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public string $conversationUuid) {}

    public function broadcastOn(): array
    {
        return [new Channel('conversation.'.$this->conversationUuid)];
    }

    public function broadcastAs(): string
    {
        return 'UserBlocked';
    }
}
