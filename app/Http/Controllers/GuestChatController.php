<?php

namespace App\Http\Controllers;

use App\Models\GuestSession;
use App\Services\AutoReplyService;
use App\Services\ChatService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;

class GuestChatController extends Controller
{
    public function start(Request $request, ChatService $chat): JsonResponse
    {
        $validated = $request->validate(['name' => ['nullable', 'string', 'min:2', 'max:100']]);
        $token = $request->cookie('sukaasih_guest');
        $identity = $request->attributes->get('guestIdentity') ?? (is_string($token) ? GuestSession::query()->with('guestIdentity')->where('token_hash', hash('sha256', $token))->whereNull('revoked_at')->where('expires_at', '>', now())->first()?->guestIdentity : null);
        if (! $identity && empty($validated['name'])) {
            return response()->json(['message' => 'Nama wajib diisi untuk memulai chat.'], 422);
        }
        $result = $chat->start($identity, $validated['name'] ?? null, ! is_string($token));
        $response = response()->json(['data' => ['conversation' => $result['conversation'], 'messages' => $result['conversation']->messages()->orderBy('sequence')->get()]], $result['token'] ? 201 : 200);
        if ($result['token']) {
            $response->withCookie(Cookie::make('sukaasih_guest', $result['token'], 60 * 24 * 30, '/', null, $request->isSecure() || app()->isProduction(), true, false, 'lax'));
        }

        return $response;
    }

    public function current(Request $request): JsonResponse
    {
        $conversation = $request->attributes->get('guestIdentity')->conversations()->whereIn('status', ['pending', 'open'])->with('messages')->first();

        return response()->json(['data' => $conversation]);
    }

    public function show(Request $request, string $uuid): JsonResponse
    {
        $conversation = $request->attributes->get('guestIdentity')->conversations()->where('uuid', $uuid)->with('messages')->firstOrFail();

        return response()->json(['data' => $conversation]);
    }

    public function messages(Request $request, string $uuid): JsonResponse
    {
        $conversation = $request->attributes->get('guestIdentity')->conversations()->where('uuid', $uuid)->firstOrFail();
        $messages = $conversation->messages()->when($request->integer('after'), fn ($query, $after) => $query->where('sequence', '>', $after))->orderBy('sequence')->paginate(50);

        return response()->json(['data' => $messages]);
    }

    public function send(Request $request, string $uuid, ChatService $chat): JsonResponse
    {
        $validated = $request->validate(['body' => ['required', 'string', 'max:2000'], 'client_message_uuid' => ['required', 'uuid']]);
        $conversation = $request->attributes->get('guestIdentity')->conversations()->where('uuid', $uuid)->firstOrFail();
        $message = $chat->send($conversation, 'guest', null, $validated['body'], $validated['client_message_uuid']);
        $botMessages = app(AutoReplyService::class)->respond($message, $chat);

        return response()->json(['data' => $message, 'bot_messages' => $botMessages], 201);
    }

    public function revoke(Request $request): JsonResponse
    {
        $token = $request->cookie('sukaasih_guest');
        if (is_string($token)) {
            GuestSession::query()->where('token_hash', hash('sha256', $token))->update(['revoked_at' => now()]);
        }

        return response()->json(['message' => 'Guest session revoked.'])->withCookie(Cookie::forget('sukaasih_guest'));
    }
}
