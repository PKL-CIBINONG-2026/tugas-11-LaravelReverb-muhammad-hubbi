<?php

namespace App\Events;

use App\Models\Conversation;
use Illuminate\Broadcasting\Channel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class ConversationStarted implements ShouldBroadcastNow, ShouldDispatchAfterCommit
{
    use Dispatchable, SerializesModels;

    public function __construct(public Conversation $conversation) {}

    public function broadcastOn(): array
    {
        return [new Channel('agent-dashboard')];
    }

    public function broadcastAs(): string
    {
        return 'ConversationStarted';
    }

    public function broadcastWith(): array
    {
        return [
            'uuid' => $this->conversation->uuid,
            'guest_name' => $this->conversation->guestIdentity->guest_name,
        ];
    }
}
