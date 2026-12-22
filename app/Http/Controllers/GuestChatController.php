<?php

namespace App\Http\Controllers;

use App\Events\MessageSent;
use App\Events\ConversationStarted;
use App\Models\AutoReply;
use App\Models\BlockedUser;
use App\Models\GuestIdentity;
use App\Models\GuestSession;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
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
        $isBlocked = $guest?->phone_number !== null
            && BlockedUser::query()->where('phone_number', $guest->phone_number)->exists();

        return view('welcome', compact('conversation', 'guest', 'isBlocked'));
    }

    public function start(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'phone_number' => ['required', 'string', 'regex:/^\+(?:[1-9][0-9]{7,14})$/', 'not_regex:/^\+?0/'],
        ], [
            'name.required' => 'Nama wajib diisi.',
            'name.min' => 'Nama harus terdiri dari minimal 2 karakter.',
            'name.max' => 'Nama tidak boleh lebih dari 100 karakter.',
            'phone_number.required' => 'Nomor telepon wajib diisi.',
            'phone_number.regex' => 'Format nomor tidak valid. Pilih kode negara lalu masukkan nomor yang terdiri dari 8–15 digit.',
        ]);
        $phoneNumber = preg_replace('/^08/', '+628', $data['phone_number']);

        if (BlockedUser::query()->where('phone_number', $phoneNumber)->exists()) {
            return back()->withErrors(['phone_number' => 'Nomor telepon ini diblokir. Hubungi customer service jika merasa ini kesalahan.'])->withInput();
        }
        $guest = GuestIdentity::query()->create([
            'uuid' => (string) Str::uuid(),
            'guest_name' => $data['name'],
            'phone_number' => $phoneNumber,
        ]);
        $token = Str::random(64);
        $guest->sessions()->create(['token_hash' => hash('sha256', $token), 'expires_at' => now()->addDays(30)]);
        $conversation = $guest->conversations()->create(['uuid' => (string) Str::uuid(), 'status' => 'open', 'started_at' => now()]);
        ConversationStarted::dispatch($conversation->load('guestIdentity'));

        return redirect()->route('chat')->withCookie(cookie('sukaasih_guest', $token, 60 * 24 * 30, '/', null, $request->isSecure() || app()->isProduction(), true, false, 'lax'));
    }

    public function send(Request $request): RedirectResponse|Response
    {
        $data = $request->validate(['body' => ['required', 'string', 'max:2000']]);
        $token = $request->cookie('sukaasih_guest');
        $guest = is_string($token)
            ? GuestSession::query()->where('token_hash', hash('sha256', $token))->where('expires_at', '>', now())->first()?->guestIdentity
            : null;
        abort_unless($guest, 403);
        if ($guest->phone_number !== null && BlockedUser::query()->where('phone_number', $guest->phone_number)->exists()) {
            return response()->view('chat-blocked', status: 403);
        }
        $conversation = $guest->conversations()->where('uuid', $request->input('conversation'))->where('status', 'open')->firstOrFail();

        $message = $conversation->messages()->create([
            'uuid' => (string) Str::uuid(),
            'sender_type' => 'guest',
            'sequence' => ((int) $conversation->messages()->max('sequence')) + 1,
            'body' => $data['body'],
        ]);

        MessageSent::dispatch($message);
        $normalizedMessage = mb_strtolower(trim($message->body));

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
