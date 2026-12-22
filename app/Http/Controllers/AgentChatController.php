<?php

namespace App\Http\Controllers;

use App\Events\MessageSent;
use App\Models\BlockedUser;
use App\Models\Conversation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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

        return view('agent-dashboard', ['conversations' => Conversation::query()->where('status', 'open')->with('guestIdentity')->latest()->get(), 'conversation' => $conversation, 'isBlocked' => $conversation->guestIdentity->phone_number !== null && BlockedUser::query()->where('phone_number', $conversation->guestIdentity->phone_number)->exists()]);
    }

    public function send(Request $request, string $uuid): RedirectResponse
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

        return redirect()->route('agent.conversation', $uuid);
    }

    public function close(string $uuid): RedirectResponse
    {
        $conversation = Conversation::query()->where('uuid', $uuid)->firstOrFail();
        $conversation->update(['status' => 'closed', 'closed_at' => now()]);

        return redirect()->route('agent.inbox');
    }
}
