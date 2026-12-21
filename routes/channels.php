<?php

use App\Models\Conversation;
use App\Models\GuestIdentity;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('cs.inbox', function ($user): bool {
    return in_array($user->role, ['admin', 'supervisor', 'agent'], true) && $user->is_active;
});

Broadcast::channel('conversation.{uuid}', function ($user, string $uuid): bool {
    $conversation = Conversation::query()->where('uuid', $uuid)->first();

    return $conversation && ($user instanceof GuestIdentity
        ? $conversation->guest_identity_id === $user->id
        : (in_array($user->role, ['admin', 'supervisor'], true) || $conversation->assigned_agent_id === $user->id));
});
