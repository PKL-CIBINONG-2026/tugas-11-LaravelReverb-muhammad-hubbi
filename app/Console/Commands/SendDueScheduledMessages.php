<?php

namespace App\Console\Commands;

use App\Jobs\SendScheduledMessage;
use App\Models\ScheduledMessage;
use Illuminate\Console\Command;

class SendDueScheduledMessages extends Command
{
    protected $signature = 'messages:send-due-scheduled';

    protected $description = 'Send scheduled chat messages whose delivery time has passed';

    public function handle(): int
    {
        ScheduledMessage::query()
            ->where('send_at', '<=', now())
            ->orderBy('id')
            ->eachById(function (ScheduledMessage $scheduledMessage): void {
                SendScheduledMessage::dispatchSync($scheduledMessage->id);
            });

        return self::SUCCESS;
    }
}
