<?php

use App\Models\BlockedUser;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Str;

beforeEach(function (): void {
    Artisan::call('migrate:fresh', ['--force' => true]);
    $this->withoutVite();
});

test('blocking a conversation blocks its guest from sending more messages', function (): void {
    $agent = User::factory()->create();
    $conversation = Conversation::query()->create([
        'uuid' => (string) Str::uuid(),
        'token_hash' => hash('sha256', $token = Str::random(64)),
        'status' => 'open',
        'phone_number' => '+628123456789',
        'started_at' => now(),
        'expires_at' => now()->addMinutes(15),
        'closed_at' => now(),
    ]);

    $this->actingAs($agent)
        ->post(route('agent.blocked-users.store', $conversation->uuid))
        ->assertRedirect(route('agent.blocked-users'));

    expect(BlockedUser::query()->where('phone_number', $conversation->phone_number)->exists())->toBeTrue();

    $this->withUnencryptedCookie('sukaasih_guest', $token)
        ->post(route('chat.send'), ['conversation' => $conversation->uuid, 'body' => 'Masih bisa?'])
        ->assertForbidden();

    $this->withUnencryptedCookie('sukaasih_guest', $token)
        ->get(route('chat'))
        ->assertOk()
        ->assertDontSee('name="body"');

    expect(Message::query()->where('conversation_id', $conversation->id)->exists())->toBeFalse();
});

test('blocking targets the selected conversation instead of the first conversation', function (): void {
    $agent = User::factory()->create();
    Conversation::query()->create([
        'uuid' => (string) Str::uuid(),
        'token_hash' => hash('sha256', Str::random(64)),
        'status' => 'open',
        'phone_number' => '+628111111111',
        'started_at' => now(),
        'expires_at' => now()->addMinutes(15),
        'closed_at' => now(),
    ]);
    $selected = Conversation::query()->create([
        'uuid' => (string) Str::uuid(),
        'token_hash' => hash('sha256', Str::random(64)),
        'status' => 'open',
        'phone_number' => '+628222222222',
        'started_at' => now(),
        'expires_at' => now()->addMinutes(15),
        'closed_at' => now(),
    ]);

    $this->actingAs($agent)->post(route('agent.blocked-users.store', $selected->uuid));

    expect(BlockedUser::query()->where('phone_number', '+628222222222')->exists())->toBeTrue()
        ->and(BlockedUser::query()->where('phone_number', '+628111111111')->exists())->toBeFalse();
});
