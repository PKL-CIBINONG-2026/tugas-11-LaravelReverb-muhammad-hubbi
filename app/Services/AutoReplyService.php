<?php

namespace App\Services;

use App\Models\AutoReplyRule;
use App\Models\Message;
use Illuminate\Support\Str;

class AutoReplyService
{
    public function respond(Message $message, ChatService $chat): array
    {
        if ($message->sender_type !== 'guest' || $message->conversation->status === 'closed' || $message->conversation->guestIdentity->blockingRecords()->whereNull('unblocked_at')->where(fn ($query) => $query->where('type', 'permanent')->orWhere('expires_at', '>', now()))->exists()) {
            return [];
        }
        $normalized = mb_strtolower(trim(preg_replace('/[^\pL\pN\s]/u', ' ', $message->body) ?? ''));
        $normalized = preg_replace('/\s+/u', ' ', $normalized) ?? $normalized;
        $rules = AutoReplyRule::query()->where('is_active', true)->with('keywords')->orderBy('priority')->get();
        $responses = $rules->filter(fn ($rule): bool => $rule->keywords->contains(fn ($keyword): bool => preg_match('/(?<![\pL\pN])'.preg_quote($keyword->normalized_keyword, '/').'(?![\pL\pN])/u', $normalized) === 1))->pluck('response')->unique()->values();

        return $responses->map(fn (string $response) => $chat->send($message->conversation, 'bot', null, $response, (string) Str::uuid()))->all();
    }
}
