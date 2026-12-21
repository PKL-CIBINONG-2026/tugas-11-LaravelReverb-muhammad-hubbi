<?php

use App\Models\AgentProfile;
use App\Models\GuestIdentity;
use App\Models\User;
use App\Services\ChatService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

beforeEach(function (): void {
    Artisan::call('migrate:fresh', ['--force' => true]);
    $this->withoutVite();
});

function makeAvailableAgent(): User
{
    $user = User::factory()->create(['role' => 'agent', 'is_active' => true]);
    AgentProfile::query()->create(['user_id' => $user->id, 'availability_status' => 'available', 'max_active_conversations' => 5]);

    return $user;
}

test('guest start creates a hashed credential and one welcome message', function () {
    makeAvailableAgent();
    $response = $this->postJson('/api/chat/conversations', ['name' => 'Ayu']);
    $response->assertCreated()->assertCookie('sukaasih_guest')->assertJsonPath('data.conversation.status', 'open');
    $this->assertDatabaseCount('guest_identities', 1);
    $this->assertDatabaseCount('messages', 1);
    expect(DB::table('guest_sessions')->value('token_hash'))->toMatch('/^[a-f0-9]{64}$/');
});

test('guest session cookie authenticates and authorizes its conversation channel', function () {
    $guest = GuestIdentity::query()->create(['uuid' => (string) Str::uuid(), 'guest_name' => 'Ayu']);
    $conversation = $guest->conversations()->create(['uuid' => (string) Str::uuid(), 'status' => 'pending', 'started_at' => now()]);
    $token = Str::random(64);
    $guest->sessions()->create(['token_hash' => hash('sha256', $token), 'expires_at' => now()->addDay()]);
    $response = $this->withUnencryptedCookie('sukaasih_guest', $token)->post('/broadcasting/auth', ['socket_id' => '123.456', 'channel_name' => 'private-conversation.'.$conversation->uuid], ['Accept' => 'application/json']);
    expect($response->status())->toBe(200);
});

test('guest cannot read another identity conversation', function () {
    $guest = GuestIdentity::query()->create(['uuid' => (string) Str::uuid(), 'guest_name' => 'One']);
    $other = GuestIdentity::query()->create(['uuid' => (string) Str::uuid(), 'guest_name' => 'Two']);
    $conversation = $other->conversations()->create(['uuid' => (string) Str::uuid(), 'status' => 'pending', 'started_at' => now()]);
    $this->getJson("/api/chat/conversations/{$conversation->uuid}")->assertUnauthorized();
});

test('guest message idempotency prevents duplicate records', function () {
    $guest = GuestIdentity::query()->create(['uuid' => (string) Str::uuid(), 'guest_name' => 'Ayu']);
    $conversation = $guest->conversations()->create(['uuid' => (string) Str::uuid(), 'status' => 'pending', 'started_at' => now()]);
    $message = app(ChatService::class)->send($conversation, 'guest', null, 'Halo', (string) Str::uuid());
    app(ChatService::class)->send($conversation, 'guest', null, 'Halo', $message->client_message_uuid);
    expect($conversation->messages()->where('sender_type', 'guest')->count())->toBe(1);
});

test('blocked guest cannot send messages', function () {
    $guest = GuestIdentity::query()->create(['uuid' => (string) Str::uuid(), 'guest_name' => 'Ayu']);
    $conversation = $guest->conversations()->create(['uuid' => (string) Str::uuid(), 'status' => 'pending', 'started_at' => now()]);
    $admin = User::factory()->create(['role' => 'admin']);
    $guest->blockingRecords()->create(['blocked_by' => $admin->id, 'reason' => 'Spam', 'type' => 'temporary', 'blocked_at' => now(), 'expires_at' => now()->addHours(24)]);
    $this->withSession(['_token' => 'test'])->postJson("/api/chat/conversations/{$conversation->uuid}/messages", ['body' => 'Halo', 'client_message_uuid' => (string) Str::uuid()])->assertUnauthorized();
});

test('agent can claim a pending conversation only once', function () {
    $first = makeAvailableAgent();
    $second = makeAvailableAgent();
    $guest = GuestIdentity::query()->create(['uuid' => (string) Str::uuid(), 'guest_name' => 'Ayu']);
    $conversation = $guest->conversations()->create(['uuid' => (string) Str::uuid(), 'status' => 'pending', 'started_at' => now()]);
    $this->actingAs($first)->postJson("/api/agent/conversations/{$conversation->uuid}/assign")->assertOk();
    $this->actingAs($second)->postJson("/api/agent/conversations/{$conversation->uuid}/assign")->assertStatus(409);
    expect($conversation->refresh()->assigned_agent_id)->toBe($first->id)->and($conversation->assignments()->count())->toBe(1);
});
