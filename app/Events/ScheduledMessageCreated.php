<?php

namespace App\Events;

use App\Models\ScheduledMessage;
use Illuminate\Broadcasting\Channel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class ScheduledMessageCreated implements ShouldBroadcastNow, ShouldDispatchAfterCommit
{
    use Dispatchable, SerializesModels;

    public function __construct(public ScheduledMessage $scheduledMessage) {}

    public function broadcastOn(): array
    {
        return [new Channel('conversation.'.$this->scheduledMessage->conversation->uuid)];
    }

    public function broadcastAs(): string
    {
        return 'ScheduledMessageCreated';
    }

    public function broadcastWith(): array
    {
        return [
            'id' => $this->scheduledMessage->id,
            'conversation_uuid' => $this->scheduledMessage->conversation->uuid,
            'body' => $this->scheduledMessage->body,
            'send_at' => $this->scheduledMessage->send_at->toISOString(),
        ];
    }
}
