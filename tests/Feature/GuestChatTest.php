<?php

use App\Models\GuestIdentity;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

beforeEach(function (): void {
    Artisan::call('migrate:fresh', ['--force' => true]);
    $this->withoutVite();
});

test('guest starts a chat using a normal web form', function (): void {
    $this->post('/chat/start', ['name' => 'Ayu'])->assertRedirect('/')->assertCookie('sukaasih_guest');

    $this->assertDatabaseCount('guest_identities', 1);
    $this->assertDatabaseCount('conversations', 1);
    expect(DB::table('guest_sessions')->value('token_hash'))->toMatch('/^[a-f0-9]{64}$/');
});

test('guest can send message and its page shows conversation', function (): void {
    $guest = GuestIdentity::query()->create(['uuid' => (string) Str::uuid(), 'guest_name' => 'Ayu']);
    $conversation = $guest->conversations()->create(['uuid' => (string) Str::uuid(), 'status' => 'open', 'started_at' => now()]);
    $token = Str::random(64);
    $guest->sessions()->create(['token_hash' => hash('sha256', $token), 'expires_at' => now()->addDay()]);

    $this->withCookie('sukaasih_guest', $token)->post('/chat/send', ['body' => 'Halo CS', 'conversation' => $conversation->uuid])->assertRedirect('/');
    $this->assertDatabaseHas('messages', ['conversation_id' => $conversation->id, 'body' => 'Halo CS', 'sender_type' => 'guest']);
});

test('agent logs in and replies with a normal web form', function (): void {
    $agent = User::factory()->create();
    $guest = GuestIdentity::query()->create(['uuid' => (string) Str::uuid(), 'guest_name' => 'Ayu']);
    $conversation = $guest->conversations()->create(['uuid' => (string) Str::uuid(), 'status' => 'open', 'started_at' => now()]);

    $this->post("/agent/conversations/{$conversation->uuid}/send", ['body' => 'Halo'])->assertRedirect('/login');
    $this->actingAs($agent)->post("/agent/conversations/{$conversation->uuid}/send", ['body' => 'Halo'])->assertRedirect(route('agent.conversation', $conversation->uuid));
    $this->assertDatabaseHas('messages', ['conversation_id' => $conversation->id, 'body' => 'Halo', 'sender_type' => 'agent']);
});

test('guest cannot send message to a different guest conversation', function (): void {
    $guest = GuestIdentity::query()->create(['uuid' => (string) Str::uuid(), 'guest_name' => 'Ayu']);
    $other = GuestIdentity::query()->create(['uuid' => (string) Str::uuid(), 'guest_name' => 'Budi']);
    $conversation = $other->conversations()->create(['uuid' => (string) Str::uuid(), 'status' => 'open', 'started_at' => now()]);
    $token = Str::random(64);
    $guest->sessions()->create(['token_hash' => hash('sha256', $token), 'expires_at' => now()->addDay()]);

    $this->withCookie('sukaasih_guest', $token)->post('/chat/send', ['body' => 'Halo', 'conversation' => $conversation->uuid])->assertNotFound();
});
