<?php

namespace App\Events;

use App\Models\Message;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class MessageSent implements ShouldBroadcastNow, ShouldDispatchAfterCommit
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public Message $message) {}

    public function broadcastOn(): array
    {
        return [new Channel('conversation.'.$this->message->conversation->uuid)];
    }

    public function broadcastAs(): string
    {
        return 'MessageSent';
    }

    public function broadcastWith(): array
    {
        return [
            'id' => $this->message->uuid,
            'conversation_uuid' => $this->message->conversation->uuid,
            'sender_type' => $this->message->sender_type,
            'sender_id' => $this->message->sender_id,
            'sequence' => $this->message->sequence,
            'body' => $this->message->body,
            'scheduled_message_id' => $this->message->getAttribute('scheduled_message_id'),
            'created_at' => $this->message->created_at->toISOString()];
    }
}
