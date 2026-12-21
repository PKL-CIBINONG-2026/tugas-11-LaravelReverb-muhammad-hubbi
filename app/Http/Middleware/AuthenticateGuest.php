<?php

namespace App\Http\Middleware;

use App\Models\GuestSession;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateGuest
{
    public function handle(Request $request, Closure $next, bool $optional = false): Response
    {
        $token = $request->cookie('sukaasih_guest');
        $session = is_string($token) ? GuestSession::query()->with('guestIdentity')->where('token_hash', hash('sha256', $token))->whereNull('revoked_at')->where('expires_at', '>', now())->first() : null;

        if (! $session && $optional && ! is_string($token)) {
            return $next($request);
        }
        abort_unless($session, 401, 'Guest session is invalid or expired.');
        abort_if($session->guestIdentity->blockingRecords()->whereNull('unblocked_at')->where(fn ($query) => $query->where('type', 'permanent')->orWhere('expires_at', '>', now()))->exists(), 403, 'This guest is blocked.');

        $request->attributes->set('guestIdentity', $session->guestIdentity);
        $session->forceFill(['last_used_at' => now()])->save();

        return $next($request);
    }
}
