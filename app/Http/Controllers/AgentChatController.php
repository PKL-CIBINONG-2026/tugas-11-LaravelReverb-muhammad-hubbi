<?php

namespace App\Http\Controllers;

use App\Events\ConversationExpired;
use App\Events\MessageSent;
use App\Events\ScheduledMessageCancelled;
use App\Events\ScheduledMessageCreated;
use App\Jobs\SendScheduledMessage;
use App\Models\BlockedUser;
use App\Models\Conversation;
use App\Models\ScheduledMessage;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AgentChatController extends Controller
{
    public function index(): View
    {
        $conversations = Conversation::query()->latest()->get();

        return view('agent-dashboard', compact('conversations'));
    }

    public function sync(Request $request): JsonResponse
    {
        $data = $request->validate([
            'conversation' => ['nullable', 'uuid'],
            'after' => ['nullable', 'integer', 'min:0'],
        ]);

        $conversations = Conversation::query()
            ->with('guestIdentity:id,guest_name')
            ->latest()
            ->get(['id', 'uuid', 'guest_identity_id']);

        $messages = [];
        if (! empty($data['conversation'])) {
            $conversation = Conversation::query()->where('uuid', $data['conversation'])->where('status', 'open')->firstOrFail();
            $data['conversation'] = $conversation->uuid;
            $messages = $conversation->messages()
                ->when(isset($data['after']), fn ($query) => $query->where('sequence', '>', $data['after']))
                ->orderBy('sequence')
                ->get([
                    'uuid as id',
                    'conversation_id',
                    'sender_type',
                    'sender_id',
                    'sequence',
                    'body',
                    'created_at',
                ])
                ->toArray();
        }

        return response()->json([
            'conversations' => $conversations->map(fn ($conversation): array => [
                'uuid' => $conversation->uuid,
                'guest_name' => $conversation->guest_name,
                'status' => $conversation->status,
            ])->all(),
            'messages' => $messages,
        ]);
    }

    public function sessionStatus(Request $request): JsonResponse
    {
        $conversationUuid = $request->query('conversation');
        $conversation = is_string($conversationUuid)
            ? Conversation::query()->where('uuid', $conversationUuid)->first()
            : null;

        return response()->json([
            'expires_at' => $conversation?->expires_at?->timestamp ?? $this->sessionExpiresAt($request),
            'server_time' => now()->timestamp,
        ]);
    }

    public function show(string $uuid): View
    {
        $conversation = Conversation::query()->where('uuid', $uuid)->with('messages')->firstOrFail();

        return view('agent-dashboard', [
            'conversations' => Conversation::query()->latest()->get(),
            'conversation' => $conversation,
            'scheduledMessages' => ScheduledMessage::query()->where('conversation_id', $conversation->id)->where('send_at', '>', now())->orderBy('send_at')->get(),
            'isBlocked' => $conversation->phone_number !== null && BlockedUser::query()->where('phone_number', $conversation->phone_number)->exists(),
        ]);
    }

    public function send(Request $request, string $uuid): Response|RedirectResponse
    {
        $data = $request->validate(['body' => ['required', 'string', 'max:2000']]);
        $conversation = Conversation::query()->where('uuid', $uuid)->firstOrFail();
        if ($conversation->expires_at->isPast()) {
            if ($conversation->status === 'open') {
                $conversation->update(['status' => 'closed', 'closed_at' => $conversation->expires_at]);
                ConversationExpired::dispatch($conversation);
            }

            return redirect()->route('agent.conversation', $uuid)->withErrors(['body' => 'Sesi chat telah berakhir.']);
        }
        abort_unless($conversation->status === 'open', 404);
        $message = $conversation->messages()->create([
            'uuid' => (string) Str::uuid(),
            'sender_type' => 'agent',
            'sender_id' => $request->user()->id,
            'sequence' => ((int) $conversation->messages()->max('sequence')) + 1,
            'body' => $data['body'],
        ]);
        MessageSent::dispatch($message);

        if ($request->expectsJson()) {
            return response()->noContent();
        }

        return redirect()->route('agent.conversation', $uuid);
    }

    public function schedule(Request $request, string $uuid): RedirectResponse
    {
        $data = $request->validate([
            'body' => ['required', 'string', 'max:2000'],
            'send_at' => ['required', 'date_format:Y-m-d\TH:i'],
            'timezone_offset' => ['required', 'integer', 'between:-840,840'],
        ]);

        $conversation = Conversation::query()->where('uuid', $uuid)->firstOrFail();
        if ($conversation->expires_at->isPast()) {
            if ($conversation->status === 'open') {
                $conversation->update(['status' => 'closed', 'closed_at' => $conversation->expires_at]);
                ConversationExpired::dispatch($conversation);
            }

            return back()->withErrors(['send_at' => 'Sesi chat telah berakhir.']);
        }
        abort_unless($conversation->status === 'open', 404);
        $sendAt = Carbon::createFromFormat('Y-m-d\TH:i', $data['send_at'], $this->timezoneOffset((int) $data['timezone_offset']))->utc();
        if ($sendAt->isPast()) {
            return back()->withErrors(['send_at' => 'Waktu pengiriman harus setelah waktu saat ini.'])->withInput();
        }
        if ($sendAt->greaterThan($conversation->expires_at)) {
            return back()->withErrors(['send_at' => 'Waktu pengiriman tidak boleh melewati waktu berakhirnya sesi chat tamu.'])->withInput();
        }
        $scheduledMessage = ScheduledMessage::query()->create([
            'conversation_id' => $conversation->id,
            'user_id' => $request->user()->id,
            'body' => trim($data['body']),
            'send_at' => $sendAt,
        ]);

        SendScheduledMessage::dispatch($scheduledMessage->id)->delay($scheduledMessage->send_at);
        ScheduledMessageCreated::dispatch($scheduledMessage);

        return redirect()->route('agent.conversation', $uuid)->with('status', 'Pesan berhasil dijadwalkan.');
    }

    public function cancelScheduled(ScheduledMessage $scheduledMessage): RedirectResponse
    {
        abort_unless($scheduledMessage->user_id === request()->user()->id, 403);

        $conversationUuid = $scheduledMessage->conversation->uuid;
        DB::transaction(function () use ($scheduledMessage): void {
            $locked = ScheduledMessage::query()->whereKey($scheduledMessage->getKey())->lockForUpdate()->first();
            abort_unless($locked, 409, 'Pesan ini sudah dikirim atau dibatalkan.');
            $locked->delete();
        });
        ScheduledMessageCancelled::dispatch($conversationUuid, $scheduledMessage->id);

        return redirect()->route('agent.conversation', $conversationUuid)->with('status', 'Jadwal pesan dibatalkan.');
    }

    public function close(string $uuid): RedirectResponse
    {
        $conversation = Conversation::query()->where('uuid', $uuid)->firstOrFail();
        $conversation->update(['status' => 'closed', 'closed_at' => now()]);

        return redirect()->route('agent.inbox');
    }

    private function sessionExpiresAt(Request $request): int
    {
        $sessionStartedAt = $request->session()->get('session_started_at');

        if (! is_int($sessionStartedAt)) {
            $sessionStartedAt = time();
            $request->session()->put('session_started_at', $sessionStartedAt);
        }

        return $sessionStartedAt + (int) config('session.lifetime') * 60;
    }

    private function timezoneOffset(int $browserOffset): string
    {
        $offset = -$browserOffset;

        return sprintf('%+03d:%02d', intdiv($offset, 60), abs($offset % 60));
    }
}
