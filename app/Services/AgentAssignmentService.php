<?php

namespace App\Services;

use App\Models\AgentProfile;
use App\Models\Conversation;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class AgentAssignmentService
{
    public function assignLeastActive(Conversation $conversation): ?User
    {
        return DB::transaction(function () use ($conversation): ?User {
            $conversation = Conversation::query()->lockForUpdate()->findOrFail($conversation->id);
            if ($conversation->assigned_agent_id) {
                return $conversation->assignedAgent;
            }
            $candidateIds = User::query()->where('role', 'agent')->where('is_active', true)->whereHas('agentProfile', fn ($query) => $query->where('availability_status', 'available'))->orderBy('id')->pluck('id');
            AgentProfile::query()->whereIn('user_id', $candidateIds)->orderBy('user_id')->lockForUpdate()->get();
            $agent = User::query()->where('role', 'agent')->where('is_active', true)->whereHas('agentProfile', fn ($query) => $query->where('availability_status', 'available'))
                ->withCount(['assignedConversations as active_workload' => fn ($query) => $query->whereIn('status', ['pending', 'open'])])
                ->get()->filter(fn (User $user): bool => $user->active_workload < $user->agentProfile->max_active_conversations)->sortBy([['active_workload', 'asc'], ['id', 'asc']])->first();
            if (! $agent) {
                return null;
            }
            $profile = AgentProfile::query()->where('user_id', $agent->id)->lockForUpdate()->first();
            if (! $profile || $agent->active_workload >= $profile->max_active_conversations) {
                return null;
            }
            $conversation->assignments()->create(['agent_id' => $agent->id, 'assignment_type' => 'automatic', 'assigned_at' => now()]);
            $conversation->update(['assigned_agent_id' => $agent->id, 'assigned_at' => now(), 'status' => 'open']);

            return $agent;
        });
    }
}
