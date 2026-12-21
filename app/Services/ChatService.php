<?php

namespace App\Services;

use App\Events\ConversationCreated;
use App\Events\ConversationUpdated;
use App\Events\MessageSent;
use App\Models\Conversation;
use App\Models\GuestIdentity;
use App\Models\Message;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ChatService
{
    /** @return array{identity: GuestIdentity, conversation: Conversation, token: ?string} */
    public function start(?GuestIdentity $identity, ?string $name, bool $issueSession = false): array
    {
        return DB::transaction(function () use ($identity, $name, $issueSession): array {
            if ($identity) {
                $identity = GuestIdentity::query()->lockForUpdate()->findOrFail($identity->id);
            } else {
                $identity = GuestIdentity::query()->create(['uuid' => (string) Str::uuid(), 'guest_name' => $name]);
            }

            $active = $identity->conversations()->whereIn('status', ['pending', 'open'])->first();
            if ($active) {
                $token = null;
                if ($issueSession) {
                    $token = Str::random(64);
                    $identity->sessions()->create(['token_hash' => hash('sha256', $token), 'expires_at' => now()->addDays(30)]);
                }

                return ['identity' => $identity, 'conversation' => $active, 'token' => $token];
            }

            $token = null;
            if ($issueSession) {
                $token = Str::random(64);
                $identity->sessions()->create(['token_hash' => hash('sha256', $token), 'expires_at' => now()->addDays(30)]);
            }

            $conversation = $identity->conversations()->create(['uuid' => (string) Str::uuid(), 'status' => 'pending', 'started_at' => now()]);
            $welcome = DB::table('system_settings')->where('key', 'welcome_message')->value('value');
            $body = is_string($welcome) ? json_decode($welcome, true) : $welcome;
            $body = is_string($body) && $body !== '' ? $body : 'Halo! Selamat datang di Panti Asuhan Sukaasih. Silakan sampaikan pertanyaan Anda.';
            $this->store($conversation, 'bot', null, $body, null);
            $agent = app(AgentAssignmentService::class)->assignLeastActive($conversation);
            $conversation->refresh();
            ConversationCreated::dispatch($conversation);
            if ($agent) {
                ConversationUpdated::dispatch($conversation);
            }

            return ['identity' => $identity, 'conversation' => $conversation, 'token' => $token];
        });
    }

    public function send(Conversation $conversation, string $senderType, ?int $senderId, string $body, ?string $clientUuid): Message
    {
        return DB::transaction(function () use ($conversation, $senderType, $senderId, $body, $clientUuid): Message {
            $conversation = Conversation::query()->lockForUpdate()->findOrFail($conversation->id);
            abort_if($conversation->status === 'closed', 409, 'Conversation is closed.');
            if ($clientUuid) {
                $existing = $conversation->messages()->where('client_message_uuid', $clientUuid)->first();
                if ($existing) {
                    return $existing;
                }
            }
            $message = $this->store($conversation, $senderType, $senderId, $body, $clientUuid);
            MessageSent::dispatch($message);

            return $message;
        });
    }

    private function store(Conversation $conversation, string $senderType, ?int $senderId, string $body, ?string $clientUuid): Message
    {
        $sequence = ((int) $conversation->messages()->max('sequence')) + 1;

        return $conversation->messages()->create(['uuid' => (string) Str::uuid(), 'sender_type' => $senderType, 'sender_id' => $senderId, 'client_message_uuid' => $clientUuid, 'sequence' => $sequence, 'message_type' => 'text', 'body' => $body]);
    }
}
