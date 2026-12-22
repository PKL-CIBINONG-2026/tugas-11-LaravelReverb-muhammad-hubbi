<?php

namespace App\Jobs;

use App\Events\MessageSent;
use App\Models\Message;
use App\Models\ScheduledMessage;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SendScheduledMessage implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public int $scheduledMessageId) {}

    public function handle(): void
    {
        $message = DB::transaction(function (): ?Message {
            $scheduledMessage = ScheduledMessage::query()->with('conversation')->lockForUpdate()->find($this->scheduledMessageId);

            if (! $scheduledMessage) {
                return null;
            }

            if ($scheduledMessage->send_at->isFuture()) {
                return null;
            }

            if ($scheduledMessage->conversation->status !== 'open') {
                $scheduledMessage->delete();

                return null;
            }

            $conversation = $scheduledMessage->conversation;
            $message = $conversation->messages()->create([
                'uuid' => (string) Str::uuid(),
                'sender_type' => 'agent',
                'sender_id' => $scheduledMessage->user_id,
                'sequence' => ((int) $conversation->messages()->max('sequence')) + 1,
                'body' => $scheduledMessage->body,
            ]);
            $message->setAttribute('scheduled_message_id', $scheduledMessage->id);

            $scheduledMessage->delete();

            return $message;
        });

        if ($message) {
            MessageSent::dispatch($message);
        }
    }
}
