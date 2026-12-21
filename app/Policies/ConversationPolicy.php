<?php

namespace App\Policies;

use App\Models\Conversation;
use App\Models\User;

class ConversationPolicy
{
    public function view(User $user, Conversation $conversation): bool
    {
        return $user->is_active && $user->canAccessConversation($conversation);
    }

    public function sendMessage(User $user, Conversation $conversation): bool
    {
        return $this->view($user, $conversation) && $conversation->status === 'open';
    }

    public function close(User $user, Conversation $conversation): bool
    {
        return $this->view($user, $conversation) && $conversation->status !== 'closed';
    }

    public function transfer(User $user, Conversation $conversation): bool
    {
        return $user->is_active && in_array($user->role, ['admin', 'supervisor'], true);
    }
}
