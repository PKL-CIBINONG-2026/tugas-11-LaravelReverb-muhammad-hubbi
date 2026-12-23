<?php

namespace App\Console\Commands;

use App\Events\ConversationExpired;
use App\Models\Conversation;
use Illuminate\Console\Command;

class ExpireConversations extends Command
{
    protected $signature = 'conversations:expire';

    protected $description = 'Close conversations whose guest session has expired';

    public function handle(): int
    {
        Conversation::query()
            ->where('status', 'open')
            ->where('expires_at', '<=', now())
            ->orderBy('id')
            ->eachById(function (Conversation $conversation): void {
                $updated = Conversation::query()
                    ->whereKey($conversation->getKey())
                    ->where('status', 'open')
                    ->where('expires_at', '<=', now())
                    ->update(['status' => 'closed', 'closed_at' => $conversation->expires_at]);

                if ($updated === 1) {
                    $conversation->status = 'closed';
                    ConversationExpired::dispatch($conversation);
                }
            });

        return self::SUCCESS;
    }
}
