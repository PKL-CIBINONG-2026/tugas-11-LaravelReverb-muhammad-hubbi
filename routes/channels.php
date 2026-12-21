<?php

use App\Models\Conversation;
use App\Models\User;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('conversation.{uuid}', function ($user, string $uuid): bool {
    return $user instanceof User && Conversation::query()->where('uuid', $uuid)->exists();
});
