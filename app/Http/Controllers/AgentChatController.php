<?php

namespace App\Http\Controllers;

use App\Events\ConversationUpdated;
use App\Models\Conversation;
use App\Models\User;
use App\Services\ChatService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AgentChatController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Conversation::query()->with(['guestIdentity', 'assignedAgent', 'messages' => fn ($query) => $query->latest()->limit(1)]);
        if ($request->user()->role === 'agent') {
            $query->where(fn ($query) => $query->whereNull('assigned_agent_id')->orWhere('assigned_agent_id', $request->user()->id));
        }

        return response()->json(['data' => $query->whereIn('status', ['pending', 'open'])->latest()->paginate(30)]);
    }

    public function history(Request $request): JsonResponse
    {
        $query = Conversation::query()->where('status', 'closed')->with(['guestIdentity', 'assignedAgent']);
        if ($request->user()->role === 'agent') {
            $query->where('assigned_agent_id', $request->user()->id);
        }

        return response()->json(['data' => $query->latest('closed_at')->paginate(30)]);
    }

    public function show(Request $request, string $uuid): JsonResponse
    {
        $conversation = $this->authorizedConversation($request, $uuid)->load(['guestIdentity', 'assignedAgent']);

        return response()->json(['data' => $conversation]);
    }

    public function messages(Request $request, string $uuid): JsonResponse
    {
        $conversation = $this->authorizedConversation($request, $uuid);

        return response()->json(['data' => $conversation->messages()->orderBy('sequence')->paginate(50)]);
    }

    public function assign(Request $request, string $uuid): JsonResponse
    {
        $conversation = DB::transaction(function () use ($request, $uuid) {
            $conversation = Conversation::query()->where('uuid', $uuid)->lockForUpdate()->firstOrFail();
            abort_unless($conversation->status === 'pending' && ! $conversation->assigned_agent_id, 409);
            $this->assertAgent($request);
            $this->setAssignment($conversation, $request->user()->id, $request->user()->id, 'manual');

            return $conversation->refresh();
        });
        ConversationUpdated::dispatch($conversation);

        return response()->json(['data' => $conversation]);
    }

    public function transfer(Request $request, string $uuid): JsonResponse
    {
        abort_unless(in_array($request->user()->role, ['admin', 'supervisor'], true), 403);
        $validated = $request->validate(['agent_id' => ['required', 'exists:users,id']]);
        $conversation = DB::transaction(function () use ($request, $uuid, $validated) {
            $conversation = Conversation::query()->where('uuid', $uuid)->lockForUpdate()->firstOrFail();
            $this->assertAgentId($validated['agent_id']);
            abort_if($conversation->assigned_agent_id !== $validated['agent_id'] && Conversation::query()->where('assigned_agent_id', $validated['agent_id'])->whereIn('status', ['pending', 'open'])->count() >= User::query()->findOrFail($validated['agent_id'])->agentProfile->max_active_conversations, 422, 'Agent is at capacity.');
            $this->setAssignment($conversation, $validated['agent_id'], $request->user()->id, 'transfer');

            return $conversation->refresh();
        });
        ConversationUpdated::dispatch($conversation);

        return response()->json(['data' => $conversation]);
    }

    public function send(Request $request, string $uuid, ChatService $chat): JsonResponse
    {
        $validated = $request->validate(['body' => ['required', 'string', 'max:2000'], 'client_message_uuid' => ['required', 'uuid']]);
        $conversation = $this->authorizedConversation($request, $uuid);
        abort_unless($conversation->assigned_agent_id === $request->user()->id || in_array($request->user()->role, ['admin', 'supervisor'], true), 403);

        return response()->json(['data' => $chat->send($conversation, 'agent', $request->user()->id, $validated['body'], $validated['client_message_uuid'])], 201);
    }

    public function close(Request $request, string $uuid): JsonResponse
    {
        $validated = $request->validate(['reason' => ['nullable', 'string', 'max:255']]);
        $conversation = DB::transaction(function () use ($request, $uuid, $validated) {
            $conversation = Conversation::query()->where('uuid', $uuid)->lockForUpdate()->firstOrFail();
            abort_unless($request->user()->canAccessConversation($conversation) || ($conversation->status === 'pending' && ! $conversation->assigned_agent_id), 403);
            abort_if($conversation->status === 'closed', 409);
            $conversation->update(['status' => 'closed', 'closed_at' => now(), 'closed_by' => $request->user()->id, 'close_reason' => $validated['reason'] ?? null]);
            $conversation->assignments()->whereNull('ended_at')->update(['ended_at' => now()]);

            return $conversation->refresh();
        });
        ConversationUpdated::dispatch($conversation);

        return response()->json(['data' => $conversation]);
    }

    private function authorizedConversation(Request $request, string $uuid, bool $allowPending = false): Conversation
    {
        $conversation = Conversation::query()->where('uuid', $uuid)->firstOrFail();
        abort_unless(in_array($request->user()->role, ['admin', 'supervisor'], true) || $conversation->assigned_agent_id === $request->user()->id || ($allowPending && $conversation->status === 'pending' && ! $conversation->assigned_agent_id), 403);

        return $conversation;
    }

    private function assertAgent(Request $request): void
    {
        $this->assertAgentId($request->user()->id);
    }

    private function assertAgentId(int $id): void
    {
        $agent = User::query()->whereKey($id)->where('role', 'agent')->where('is_active', true)->firstOrFail();
        abort_unless($agent->agentProfile?->availability_status === 'available', 422, 'Agent is not available.');
        $activeWorkload = Conversation::query()->where('assigned_agent_id', $id)->whereIn('status', ['pending', 'open'])->count();
        abort_if($activeWorkload >= $agent->agentProfile->max_active_conversations, 422, 'Agent is at capacity.');
    }

    private function setAssignment(Conversation $conversation, int $agentId, ?int $assignedBy, string $type): void
    {
        $conversation->assignments()->whereNull('ended_at')->update(['ended_at' => now()]);
        $conversation->assignments()->create(['agent_id' => $agentId, 'assigned_by' => $assignedBy, 'assignment_type' => $type, 'assigned_at' => now()]);
        $conversation->update(['assigned_agent_id' => $agentId, 'assigned_at' => now(), 'status' => 'open']);
    }
}
