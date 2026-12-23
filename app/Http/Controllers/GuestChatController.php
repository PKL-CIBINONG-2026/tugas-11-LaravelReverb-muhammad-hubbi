<?php

namespace App\Http\Controllers;

use App\Events\ConversationExpired;
use App\Events\MessageSent;
use App\Models\AutoReply;
use App\Models\BlockedUser;
use App\Models\Conversation;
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

        $conversation = is_string($token)
            ? Conversation::query()->where('token_hash', hash('sha256', $token))->with('messages')->first()
            : null;

        if ($conversation?->status === 'open' && $conversation->expires_at->isPast()) {
            $conversation->update(['status' => 'closed', 'closed_at' => $conversation->expires_at]);
            ConversationExpired::dispatch($conversation);
        }

        if ($conversation?->status === 'closed') {
            return view('welcome', ['conversation' => null]);
        }

        return view('welcome', compact('conversation'));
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
            'phone_number.regex' => 'Format nomor tidak valid. Pilih kode negara lalu masukkan nomor yang terdiri dari 8-15 digit.',
        ]);
        $phoneNumber = preg_replace('/^08/', '+628', $data['phone_number']);

        if (BlockedUser::query()->where('phone_number', $phoneNumber)->exists()) {
            return back()->withErrors(['phone_number' => 'Nomor telepon ini diblokir. Hubungi customer service jika merasa ini kesalahan.'])->withInput();
        }

        $token = Str::random(64);
        $conversation = Conversation::create([
            'uuid' => (string) Str::uuid(),
            'status' => 'open',
            'started_at' => now(),
            'closed_at' => now(),
            'token_hash' => hash('sha256', $token),
            'phone_number' => $phoneNumber,
            'expires_at' => now()->addMinutes(15),
        ]);
        $message = $conversation->messages()->create([
            'uuid' => (string) Str::uuid(),
            'sender_type' => 'bot',
            'sequence' => ((int) $conversation->messages()->max('sequence')) + 1,
            'body' =>"Halo! Terima kasih sudah menghubungi CS Sukaasih. Ada yang bisa kami bantu?"
        ]);
        MessageSent::dispatch($message);
        return redirect()->route('chat')->withCookie(cookie('sukaasih_guest', $token, 15, '/', null, $request->isSecure() || app()->isProduction(), true, false, 'lax'));
    }

    public function send(Request $request): RedirectResponse|Response
    {
        $data = $request->validate(['body' => ['required', 'string', 'max:2000']]);
        $token = $request->cookie('sukaasih_guest');
        $conversation = is_string($token)
            ? Conversation::query()->where('token_hash', hash('sha256', $token))->first()
            : null;
        abort_unless($conversation, 403);

        if ($conversation->status === 'open' && $conversation->expires_at->isPast()) {
            $conversation->update(['status' => 'closed', 'closed_at' => $conversation->expires_at]);
            ConversationExpired::dispatch($conversation);
        }

        abort_unless($conversation->status === 'open', 403, 'Sesi chat sudah berakhir.');
        if ($conversation->phone_number !== null && BlockedUser::query()->where('phone_number', $conversation->phone_number)->exists()) {
            return response()->view('chat-blocked', status: 403);
        }
        $conversation = $conversation->where('uuid', $request->input('conversation'))->where('status', 'open')->firstOrFail();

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
