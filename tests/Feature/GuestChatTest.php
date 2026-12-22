<?php

use App\Models\AutoReply;
use App\Models\BlockedUser;
use App\Models\GuestIdentity;
use App\Models\ScheduledMessage;
use App\Models\User;
use App\Jobs\SendScheduledMessage;
use App\Events\ConversationStarted;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Event;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Artisan as ArtisanFacade;
use Illuminate\Support\Str;

beforeEach(function (): void {
    Artisan::call('migrate:fresh', ['--force' => true]);
    $this->withoutVite();
});

test('guest starts a chat using a normal web form', function (): void {
    Event::fake([ConversationStarted::class]);

    $this->post('/chat/start', ['name' => 'Ayu', 'phone_number' => '+628123456789'])->assertRedirect('/')->assertCookie('sukaasih_guest');

    $this->assertDatabaseCount('guest_identities', 1);
    $this->assertDatabaseCount('conversations', 1);
    expect(DB::table('guest_sessions')->value('token_hash'))->toMatch('/^[a-f0-9]{64}$/');
    Event::assertDispatched(ConversationStarted::class);
});

test('guest can send message and its page shows conversation', function (): void {
    $guest = GuestIdentity::query()->create(['uuid' => (string) Str::uuid(), 'guest_name' => 'Ayu']);
    $conversation = $guest->conversations()->create(['uuid' => (string) Str::uuid(), 'status' => 'open', 'started_at' => now()]);
    $token = Str::random(64);
    $guest->sessions()->create(['token_hash' => hash('sha256', $token), 'expires_at' => now()->addDay()]);

    $this->withCookie('sukaasih_guest', $token)->post('/chat/send', ['body' => 'Halo CS', 'conversation' => $conversation->uuid])->assertRedirect('/');
    $this->assertDatabaseHas('messages', ['conversation_id' => $conversation->id, 'body' => 'Halo CS', 'sender_type' => 'guest']);
});

test('guest messages receive active exact and contains auto replies', function (): void {
    $guest = GuestIdentity::query()->create(['uuid' => (string) Str::uuid(), 'guest_name' => 'Ayu']);
    $conversation = $guest->conversations()->create(['uuid' => (string) Str::uuid(), 'status' => 'open', 'started_at' => now()]);
    $token = Str::random(64);
    $guest->sessions()->create(['token_hash' => hash('sha256', $token), 'expires_at' => now()->addDay()]);

    AutoReply::query()->create(['response' => 'Jawaban contains', 'priority' => 0])->keywords()->create(['keyword' => 'bantuan']);
    AutoReply::query()->create(['response' => 'Tidak aktif', 'is_active' => false])->keywords()->create(['keyword' => 'nonaktif']);

    $this->withCookie('sukaasih_guest', $token)->post('/chat/send', [
        'body' => 'Saya butuh bantuan dan nonaktif',
        'conversation' => $conversation->uuid,
    ])->assertRedirect('/');

    $this->assertDatabaseHas('messages', ['conversation_id' => $conversation->id, 'body' => 'Jawaban contains', 'sender_type' => 'bot']);
    $this->assertDatabaseMissing('messages', ['conversation_id' => $conversation->id, 'body' => 'Tidak aktif', 'sender_type' => 'bot']);

    $this->withCookie('sukaasih_guest', $token)->post('/chat/send', [
        'body' => 'Alamatnya dimana mas?',
        'conversation' => $conversation->uuid,
    ])->assertRedirect('/');
    $this->assertDatabaseCount('messages', 3);
});

test('find reply selects one highest-priority match when multiple keywords match', function (): void {
    AutoReply::query()->create(['response' => 'Alamat dan jam', 'priority' => 10])
        ->keywords()->create(['keyword' => ' AlAmAt ']);
    AutoReply::query()->create(['response' => 'Lokasi', 'priority' => 20])
        ->keywords()->create(['keyword' => 'dimana']);

    expect(AutoReply::findReply('Alamatnya dimana mas?')?->response)->toBe('Lokasi');
});

test('auto reply keywords cannot be reused by a different reply', function (): void {
    $firstReply = AutoReply::query()->create(['response' => 'Pertama']);
    $secondReply = AutoReply::query()->create(['response' => 'Kedua']);
    $firstReply->keywords()->create(['keyword' => 'halo']);

    expect(fn () => $secondReply->keywords()->create(['keyword' => 'halo']))->toThrow(UniqueConstraintViolationException::class);
});

test('agent logs in and replies with a normal web form', function (): void {
    $agent = User::factory()->create();
    $guest = GuestIdentity::query()->create(['uuid' => (string) Str::uuid(), 'guest_name' => 'Ayu']);
    $conversation = $guest->conversations()->create(['uuid' => (string) Str::uuid(), 'status' => 'open', 'started_at' => now()]);

    $this->post("/agent/conversations/{$conversation->uuid}/send", ['body' => 'Halo'])->assertRedirect('/login');
    $this->actingAs($agent)->post("/agent/conversations/{$conversation->uuid}/send", ['body' => 'Halo'])->assertRedirect(route('agent.conversation', $conversation->uuid));
    $this->assertDatabaseHas('messages', ['conversation_id' => $conversation->id, 'body' => 'Halo', 'sender_type' => 'agent']);
});

test('agent can schedule and cancel a message for an open conversation', function (): void {
    Bus::fake();
    $agent = User::factory()->create();
    $guest = GuestIdentity::query()->create(['uuid' => (string) Str::uuid(), 'guest_name' => 'Ayu']);
    $conversation = $guest->conversations()->create(['uuid' => (string) Str::uuid(), 'status' => 'open', 'started_at' => now()]);

    $this->actingAs($agent)->post(route('agent.schedule', $conversation->uuid), [
        'body' => 'Info terbaru',
        'hours' => 0,
        'minutes' => 5,
        'seconds' => 0,
    ])->assertRedirect(route('agent.conversation', $conversation->uuid));

    $scheduledMessage = ScheduledMessage::query()->firstOrFail();
    expect($scheduledMessage->body)->toBe('Info terbaru')
        ->and($scheduledMessage->send_at->between(now()->addMinutes(4), now()->addMinutes(6)))->toBeTrue();
    Bus::assertDispatched(SendScheduledMessage::class);

    $this->actingAs($agent)->delete(route('agent.scheduled-messages.cancel', $scheduledMessage))
        ->assertRedirect(route('agent.conversation', $conversation->uuid));
    $this->assertDatabaseMissing('scheduled_messages', ['id' => $scheduledMessage->id]);
});

test('scheduled message job sends a message and removes its schedule', function (): void {
    $agent = User::factory()->create();
    $guest = GuestIdentity::query()->create(['uuid' => (string) Str::uuid(), 'guest_name' => 'Ayu']);
    $conversation = $guest->conversations()->create(['uuid' => (string) Str::uuid(), 'status' => 'open', 'started_at' => now()]);
    $scheduledMessage = ScheduledMessage::query()->create([
        'conversation_id' => $conversation->id,
        'user_id' => $agent->id,
        'body' => 'Info terbaru',
        'send_at' => now(),
    ]);

    (new SendScheduledMessage($scheduledMessage->id))->handle();

    $this->assertDatabaseHas('messages', [
        'conversation_id' => $conversation->id,
        'sender_id' => $agent->id,
        'sender_type' => 'agent',
        'body' => 'Info terbaru',
        'sequence' => 1,
    ]);
    $this->assertDatabaseMissing('scheduled_messages', ['id' => $scheduledMessage->id]);
});

test('scheduler sends a due message when its delayed queue job was not processed', function (): void {
    $agent = User::factory()->create();
    $guest = GuestIdentity::query()->create(['uuid' => (string) Str::uuid(), 'guest_name' => 'Ayu']);
    $conversation = $guest->conversations()->create(['uuid' => (string) Str::uuid(), 'status' => 'open', 'started_at' => now()]);
    $scheduledMessage = ScheduledMessage::query()->create([
        'conversation_id' => $conversation->id,
        'user_id' => $agent->id,
        'body' => 'Pesan cadangan scheduler',
        'send_at' => now()->subSecond(),
    ]);

    ArtisanFacade::call('messages:send-due-scheduled');

    $this->assertDatabaseHas('messages', ['conversation_id' => $conversation->id, 'body' => 'Pesan cadangan scheduler']);
    $this->assertDatabaseMissing('scheduled_messages', ['id' => $scheduledMessage->id]);
});

test('guest cannot send message to a different guest conversation', function (): void {
    $guest = GuestIdentity::query()->create(['uuid' => (string) Str::uuid(), 'guest_name' => 'Ayu']);
    $other = GuestIdentity::query()->create(['uuid' => (string) Str::uuid(), 'guest_name' => 'Budi']);
    $conversation = $other->conversations()->create(['uuid' => (string) Str::uuid(), 'status' => 'open', 'started_at' => now()]);
    $token = Str::random(64);
    $guest->sessions()->create(['token_hash' => hash('sha256', $token), 'expires_at' => now()->addDay()]);

    $this->withCookie('sukaasih_guest', $token)->post('/chat/send', ['body' => 'Halo', 'conversation' => $conversation->uuid])->assertNotFound();
});

test('blocked phone cannot start or send a chat and agent can unblock it', function (): void {
    $agent = User::factory()->create();
    $guest = GuestIdentity::query()->create(['uuid' => (string) Str::uuid(), 'guest_name' => 'Ayu', 'phone_number' => '+628123456789']);
    $conversation = $guest->conversations()->create(['uuid' => (string) Str::uuid(), 'status' => 'open', 'started_at' => now()]);
    $token = Str::random(64);
    $guest->sessions()->create(['token_hash' => hash('sha256', $token), 'expires_at' => now()->addDay()]);

    $this->actingAs($agent)->post(route('agent.blocked-users.store', $conversation->uuid))->assertRedirect(route('agent.blocked-users'));
    $this->post('/chat/start', ['name' => 'Ayu', 'phone_number' => '+628123456789'])->assertSessionHasErrors('phone_number');
    $this->withCookie('sukaasih_guest', $token)->post('/chat/send', ['body' => 'Halo', 'conversation' => $conversation->uuid])->assertForbidden();
    $this->actingAs($agent)->get(route('agent.blocked-users'))->assertOk()->assertSee('+628123456789');
    $blockedUser = BlockedUser::query()->firstOrFail();
    $this->actingAs($agent)->delete(route('agent.blocked-users.destroy', $blockedUser))->assertRedirect(route('agent.blocked-users'));
    $this->assertDatabaseMissing('blocked_users', ['phone_number' => '+628123456789']);
});
