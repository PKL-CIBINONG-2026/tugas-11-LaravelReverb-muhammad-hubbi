<?php

namespace App\Providers;

use App\Models\Conversation;
use App\Models\GuestIdentity;
use App\Models\GuestSession;
use App\Policies\ConversationPolicy;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::policy(Conversation::class, ConversationPolicy::class);
        Gate::define('manage-chat', fn ($user): bool => $user->is_active && in_array($user->role, ['admin', 'supervisor'], true));
        Auth::viaRequest('guest', function ($request): ?GuestIdentity {
            $token = $request->cookie('sukaasih_guest') ?? $request->attributes->get('guestToken');
            if (! is_string($token)) {
                return null;
            }
            $session = GuestSession::query()->with('guestIdentity')->where('token_hash', hash('sha256', $token))->whereNull('revoked_at')->where('expires_at', '>', now())->first();

            return $session && ! $session->guestIdentity->blockingRecords()->whereNull('unblocked_at')->where(fn ($query) => $query->where('type', 'permanent')->orWhere('expires_at', '>', now()))->exists() ? $session->guestIdentity : null;
        });
    }
}
