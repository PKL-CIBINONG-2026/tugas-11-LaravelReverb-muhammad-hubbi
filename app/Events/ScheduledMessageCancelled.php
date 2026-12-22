<?php

namespace App\Events;

use App\Models\ScheduledMessage;
use Illuminate\Broadcasting\Channel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

class ScheduledMessageCancelled implements ShouldBroadcastNow, ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(public string $conversationUuid, public int $scheduledMessageId) {}

    public function broadcastOn(): array
    {
        return [new Channel('conversation.'.$this->conversationUuid)];
    }

    public function broadcastAs(): string
    {
        return 'ScheduledMessageCancelled';
    }

    public function broadcastWith(): array
    {
        return ['id' => $this->scheduledMessageId, 'conversation_uuid' => $this->conversationUuid];
    }
}
