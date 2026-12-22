<?php

use App\Models\AutoReply;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;

beforeEach(function (): void {
    Artisan::call('migrate:fresh', ['--force' => true]);
    $this->withoutVite();
});

test('auto reply dashboard requires an authenticated agent', function (): void {
    $this->get(route('agent.auto-replies'))->assertRedirect('/login');
});

test('agent can create update and delete auto reply with keywords', function (): void {
    $agent = User::factory()->create();
    $this->actingAs($agent)->get(route('agent.auto-replies'))->assertOk()->assertSee('Kelola auto-reply');

    $this->actingAs($agent)->post(route('agent.auto-replies.store'), [
        'response' => '  Halo, kami siap membantu.  ',
        'keywords' => " Halo, bantuan\ninfo ",
        'priority' => 10,
        'is_active' => '1',
    ])->assertRedirect(route('agent.auto-replies'));

    $autoReply = AutoReply::query()->with('keywords')->firstOrFail();
    expect($autoReply->response)->toBe('Halo, kami siap membantu.')
        ->and($autoReply->keywords->pluck('keyword')->all())->toBe(['halo', 'bantuan', 'info']);

    $this->actingAs($agent)->put(route('agent.auto-replies.update', $autoReply), [
        'response' => 'Silakan hubungi kami.',
        'keywords' => 'kontak, telepon',
        'priority' => 20,
    ])->assertRedirect(route('agent.auto-replies'));

    $autoReply->refresh();
    expect($autoReply->response)->toBe('Silakan hubungi kami.')
        ->and($autoReply->is_active)->toBeFalse()
        ->and($autoReply->keywords()->pluck('keyword')->all())->toBe(['kontak', 'telepon']);

    $this->actingAs($agent)->delete(route('agent.auto-replies.destroy', $autoReply))->assertRedirect(route('agent.auto-replies'));
    $this->assertDatabaseMissing('auto_replies', ['id' => $autoReply->id]);
    $this->assertDatabaseMissing('auto_reply_keywords', ['auto_reply_id' => $autoReply->id]);
});

test('auto reply keyword conflict keeps existing reply data intact', function (): void {
    $agent = User::factory()->create();
    $first = AutoReply::query()->create(['response' => 'Pertama']);
    $first->keywords()->create(['keyword' => 'halo']);
    $second = AutoReply::query()->create(['response' => 'Kedua']);

    $this->actingAs($agent)->put(route('agent.auto-replies.update', $second), [
        'response' => 'Diubah',
        'keywords' => 'halo',
        'priority' => 0,
    ])->assertSessionHasErrors('keywords');

    expect($second->fresh()->response)->toBe('Kedua')
        ->and($first->keywords()->pluck('keyword')->all())->toBe(['halo']);
});
