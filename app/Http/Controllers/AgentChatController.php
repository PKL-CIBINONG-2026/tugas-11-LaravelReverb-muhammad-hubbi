<?php

namespace App\Http\Controllers;

use App\Events\MessageSent;
use App\Events\ScheduledMessageCancelled;
use App\Events\ScheduledMessageCreated;
use App\Jobs\SendScheduledMessage;
use App\Models\BlockedUser;
use App\Models\Conversation;
use App\Models\ScheduledMessage;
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
        $conversations = Conversation::query()->where('status', 'open')->with('guestIdentity')->latest()->get();

        return view('agent-dashboard', compact('conversations'));
    }

    public function show(string $uuid): View
    {
        $conversation = Conversation::query()->where('uuid', $uuid)->with(['guestIdentity', 'messages'])->firstOrFail();

        return view('agent-dashboard', ['conversations' => Conversation::query()->where('status', 'open')->with('guestIdentity')->latest()->get(), 'conversation' => $conversation, 'scheduledMessages' => ScheduledMessage::query()->where('conversation_id', $conversation->id)->where('send_at', '>', now())->orderBy('send_at')->get(), 'isBlocked' => $conversation->guestIdentity->phone_number !== null && BlockedUser::query()->where('phone_number', $conversation->guestIdentity->phone_number)->exists()]);
    }

    public function send(Request $request, string $uuid): Response | RedirectResponse
    {
        $data = $request->validate(['body' => ['required', 'string', 'max:2000']]);
        $conversation = Conversation::query()->where('uuid', $uuid)->where('status', 'open')->firstOrFail();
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
            'hours' => ['required', 'integer', 'min:0', 'max:8760'],
            'minutes' => ['required', 'integer', 'min:0', 'max:59'],
            'seconds' => ['required', 'integer', 'min:0', 'max:59'],
        ]);
        $delay = ((int) $data['hours'] * 3600) + ((int) $data['minutes'] * 60) + (int) $data['seconds'];
        abort_if($delay < 1, 422, 'Waktu pengiriman harus lebih dari 0 detik.');

        $conversation = Conversation::query()->where('uuid', $uuid)->where('status', 'open')->firstOrFail();
        $scheduledMessage = ScheduledMessage::query()->create([
            'conversation_id' => $conversation->id,
            'user_id' => $request->user()->id,
            'body' => trim($data['body']),
            'send_at' => now()->addSeconds($delay),
        ]);

        SendScheduledMessage::dispatch($scheduledMessage->id)->delay($scheduledMessage->send_at);
        ScheduledMessageCreated::dispatch($scheduledMessage);

        return redirect()->route('agent.conversation', $uuid)->with('status', 'Pesan berhasil dijadwalkan.');
    }

    public function cancelScheduled(ScheduledMessage $scheduledMessage): RedirectResponse
    {
        abort_unless($scheduledMessage->user_id === request()->user()->id, 403);

        $conversationUuid = $scheduledMessage->conversation->uuid;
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
}
