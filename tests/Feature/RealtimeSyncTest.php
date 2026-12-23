<?php

use App\Models\GuestIdentity;
use App\Models\GuestSession;
use App\Models\Message;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Str;

beforeEach(function (): void {
    Artisan::call('migrate:fresh', ['--force' => true]);
    $this->withoutVite();
});

test('agent can sync only messages from an open conversation', function (): void {
    $agent = User::factory()->create();
    $guest = GuestIdentity::query()->create(['uuid' => (string) Str::uuid(), 'guest_name' => 'Ayu']);
    $conversation = $guest->conversations()->create(['uuid' => (string) Str::uuid(), 'status' => 'open', 'started_at' => now()]);
    Message::query()->create(['uuid' => (string) Str::uuid(), 'conversation_id' => $conversation->id, 'sender_type' => 'guest', 'sequence' => 1, 'body' => 'Satu']);
    Message::query()->create(['uuid' => (string) Str::uuid(), 'conversation_id' => $conversation->id, 'sender_type' => 'guest', 'sequence' => 2, 'body' => 'Dua']);

    $this->actingAs($agent)->getJson(route('agent.sync', ['conversation' => $conversation->uuid, 'after' => 1]))
        ->assertOk()
        ->assertJsonCount(1, 'messages')
        ->assertJsonPath('messages.0.body', 'Dua')
        ->assertJsonPath('messages.0.sequence', 2);

    $conversation->update(['status' => 'closed']);
    $this->actingAs($agent)->getJson(route('agent.sync', ['conversation' => $conversation->uuid]))->assertNotFound();
});

test('guest sync is limited to the guest session conversation', function (): void {
    $guest = GuestIdentity::query()->create(['uuid' => (string) Str::uuid(), 'guest_name' => 'Ayu']);
    $conversation = $guest->conversations()->create(['uuid' => (string) Str::uuid(), 'status' => 'open', 'started_at' => now()]);
    $otherGuest = GuestIdentity::query()->create(['uuid' => (string) Str::uuid(), 'guest_name' => 'Budi']);
    $otherConversation = $otherGuest->conversations()->create(['uuid' => (string) Str::uuid(), 'status' => 'open', 'started_at' => now()]);
    $token = Str::random(64);
    GuestSession::query()->create([
        'guest_identity_id' => $guest->id,
        'token_hash' => hash('sha256', $token),
        'expires_at' => now()->addDay(),
    ]);

    $this->withUnencryptedCookie('sukaasih_guest', $token)
        ->getJson(route('chat.sync', ['conversation' => $conversation->uuid]))
        ->assertOk()
        ->assertJsonCount(0, 'messages');

    $this->withUnencryptedCookie('sukaasih_guest', $token)
        ->getJson(route('chat.sync', ['conversation' => $otherConversation->uuid]))
        ->assertForbidden();
});
