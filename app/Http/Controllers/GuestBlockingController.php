<?php

namespace App\Http\Controllers;

use App\Models\GuestIdentity;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class GuestBlockingController extends Controller
{
    public function block(Request $request, GuestIdentity $guestIdentity): JsonResponse
    {
        abort_unless(in_array($request->user()->role, ['admin', 'supervisor', 'agent'], true), 403);
        $data = $request->validate(['type' => ['required', 'in:temporary,permanent'], 'reason' => ['required', 'string', 'min:3', 'max:2000']]);
        $block = DB::transaction(fn () => $guestIdentity->blockingRecords()->create(['blocked_by' => $request->user()->id, 'reason' => $data['reason'], 'type' => $data['type'], 'blocked_at' => now(), 'expires_at' => $data['type'] === 'temporary' ? now()->addHours(24) : null]));

        return response()->json(['data' => $block], 201);
    }

    public function unblock(Request $request, GuestIdentity $guestIdentity): JsonResponse
    {
        abort_unless(in_array($request->user()->role, ['admin', 'supervisor', 'agent'], true), 403);
        $block = $guestIdentity->blockingRecords()->whereNull('unblocked_at')->where(fn ($query) => $query->where('type', 'permanent')->orWhere('expires_at', '>', now()))->latest('blocked_at')->firstOrFail();
        $block->update(['unblocked_by' => $request->user()->id, 'unblocked_at' => now()]);

        return response()->json(['data' => $block]);
    }

    public function history(Request $request, GuestIdentity $guestIdentity): JsonResponse
    {
        abort_unless(in_array($request->user()->role, ['admin', 'supervisor', 'agent'], true), 403);

        return response()->json(['data' => $guestIdentity->blockingRecords()->with(['blockingAgent', 'unblockingAgent'])->latest('blocked_at')->paginate(30)]);
    }
}
