<?php

namespace App\Http\Controllers;

use App\Events\UserBlocked;
use App\Models\BlockedUser;
use App\Models\Conversation;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class BlockedUserController extends Controller
{
    public function index(): View
    {
        return view('blocked-users.index', ['blockedUsers' => BlockedUser::query()->latest()->get()]);
    }

    public function store(string $uuid): RedirectResponse
    {
        $conversation = Conversation::query()->where('uuid', $uuid)->with('guestIdentity')->firstOrFail();
        $guest = $conversation->guestIdentity;
        abort_if(blank($guest->phone_number), 422, 'Guest belum memiliki nomor telepon.');

        BlockedUser::query()->firstOrCreate(
            ['phone_number' => $guest->phone_number],
            ['guest_name' => $guest->guest_name],
        );
        UserBlocked::dispatch($conversation->uuid);

        return redirect()->route('agent.blocked-users');
    }

    public function destroy(BlockedUser $blockedUser): RedirectResponse
    {
        $blockedUser->delete();

        return redirect()->route('agent.blocked-users');
    }
}
