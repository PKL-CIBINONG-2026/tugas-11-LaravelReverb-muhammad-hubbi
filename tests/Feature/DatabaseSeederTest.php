<?php

use App\Models\AgentProfile;
use App\Models\AutoReplyRule;
use App\Models\Conversation;
use App\Models\GuestIdentity;
use App\Models\Message;
use App\Models\SystemSetting;
use App\Models\User;
use Database\Seeders\ChatMockSeeder;
use Illuminate\Support\Facades\Artisan;

beforeEach(function (): void {
    Artisan::call('migrate:fresh', ['--force' => true]);
});

test('base seeder is repeatable and preserves distinct admin and agent roles', function () {
    Artisan::call('db:seed', ['--force' => true]);
    Artisan::call('db:seed', ['--force' => true]);

    expect(User::query()->count())->toBe(2)
        ->and(User::query()->where('role', 'admin')->count())->toBe(1)
        ->and(User::query()->where('role', 'agent')->count())->toBe(1)
        ->and(AgentProfile::query()->count())->toBe(1)
        ->and(AutoReplyRule::query()->count())->toBe(2)
        ->and(SystemSetting::query()->count())->toBe(5);
});

test('chat mock seeder creates representative scenarios and is repeatable', function () {
    Artisan::call('db:seed', ['--force' => true]);
    Artisan::call('db:seed', ['--class' => ChatMockSeeder::class, '--force' => true]);
    Artisan::call('db:seed', ['--class' => ChatMockSeeder::class, '--force' => true]);

    expect(GuestIdentity::query()->count())->toBe(3)
        ->and(Conversation::query()->count())->toBe(3)
        ->and(Conversation::query()->where('status', 'open')->count())->toBe(1)
        ->and(Conversation::query()->where('status', 'pending')->count())->toBe(1)
        ->and(Conversation::query()->where('status', 'closed')->count())->toBe(1)
        ->and(Message::query()->count())->toBe(6);
});
