<?php

namespace App\Http\Controllers;

use App\Events\MessageSent;
use App\Models\AutoReply;
use App\Models\GuestIdentity;
use App\Models\GuestSession;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class GuestChatController extends Controller
{
    public function show(Request $request): View
    {
        $token = $request->cookie('sukaasih_guest');
        $guest = is_string($token)
            ? GuestSession::query()->where('token_hash', hash('sha256', $token))->where('expires_at', '>', now())->first()?->guestIdentity
            : null;
        $conversation = $guest?->conversations()->where('status', 'open')->with('messages')->first();

        return view('welcome', compact('conversation', 'guest'));
    }

    public function start(Request $request): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'min:2', 'max:100']]);
        $guest = GuestIdentity::query()->create([
            'uuid' => (string) Str::uuid(),
            'guest_name' => $data['name'],
        ]);
        $token = Str::random(64);
        $guest->sessions()->create(['token_hash' => hash('sha256', $token), 'expires_at' => now()->addDays(30)]);
        $conversation = $guest->conversations()->create(['uuid' => (string) Str::uuid(), 'status' => 'open', 'started_at' => now()]);

        return redirect()->route('chat')->withCookie(cookie('sukaasih_guest', $token, 60 * 24 * 30, '/', null, $request->isSecure() || app()->isProduction(), true, false, 'lax'));
    }

    public function send(Request $request): RedirectResponse
    {
        $data = $request->validate(['body' => ['required', 'string', 'max:2000']]);
        $token = $request->cookie('sukaasih_guest');
        $guest = is_string($token)
            ? GuestSession::query()->where('token_hash', hash('sha256', $token))->where('expires_at', '>', now())->first()?->guestIdentity
            : null;
        abort_unless($guest, 403);
        $conversation = $guest->conversations()->where('uuid', $request->input('conversation'))->where('status', 'open')->firstOrFail();

        $message = $conversation->messages()->create([
            'uuid' => (string) Str::uuid(),
            'sender_type' => 'guest',
            'sequence' => ((int) $conversation->messages()->max('sequence')) + 1,
            'body' => $data['body'],
        ]);

        MessageSent::dispatch($message);
        $normalizedMessage = mb_strtolower(trim($message));

        $autoReply = AutoReply::query()
            ->where('is_active', true)
            ->whereHas('keywords', function ($query) use ($normalizedMessage): void {
                $query->whereRaw('? LIKE CONCAT("%", keyword, "%")', [$normalizedMessage]);
            })
            ->orderByDesc('priority')
            ->first();

        if ($autoReply !== null) {
            $sequence = (int) $conversation->messages()->max('sequence');
            $replyMessage = $conversation->messages()->create([
                'uuid' => (string) Str::uuid(),
                'sender_type' => 'bot',
                'sequence' => ++$sequence,
                'body' => $autoReply->response,
            ]);

            MessageSent::dispatch($replyMessage);
        }

        return redirect()->route('chat');
    }
}
