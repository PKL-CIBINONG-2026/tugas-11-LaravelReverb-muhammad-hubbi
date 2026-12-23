<?php

use App\Http\Controllers\AgentChatController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\AutoReplyController;
use App\Http\Controllers\BlockedUserController;
use App\Http\Controllers\GuestChatController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', [GuestChatController::class, 'show'])->name('chat');
Route::post('/chat/start', [GuestChatController::class, 'start'])->name('chat.start');
Route::post('/chat/send', [GuestChatController::class, 'send'])->name('chat.send');
Route::get('/chat/sync', [GuestChatController::class, 'sync'])->name('chat.sync');

Route::get('/agent/inbox', [AgentChatController::class, 'index'])->middleware('auth')->name('agent.inbox');
Route::get('/agent/session-status', [AgentChatController::class, 'sessionStatus'])->middleware(['auth', 'web'])->name('agent.session-status');
Route::get('/agent/sync', [AgentChatController::class, 'sync'])->middleware('auth')->name('agent.sync');
Route::get('/agent/conversations/{uuid}', [AgentChatController::class, 'show'])->middleware('auth')->name('agent.conversation');
Route::post('/agent/conversations/{uuid}/send', [AgentChatController::class, 'send'])->middleware('auth')->name('agent.send');
Route::post('/agent/conversations/{uuid}/schedule', [AgentChatController::class, 'schedule'])->middleware('auth')->name('agent.schedule');
Route::delete('/agent/scheduled-messages/{scheduledMessage}', [AgentChatController::class, 'cancelScheduled'])->middleware('auth')->name('agent.scheduled-messages.cancel');
Route::post('/agent/conversations/{uuid}/close', [AgentChatController::class, 'close'])->middleware('auth')->name('agent.close');
Route::post('/agent/conversations/{uuid}/block', [BlockedUserController::class, 'store'])->middleware('auth')->name('agent.blocked-users.store');
Route::get('/agent/blocked-users', [BlockedUserController::class, 'index'])->middleware('auth')->name('agent.blocked-users');
Route::delete('/agent/blocked-users/{blockedUser}', [BlockedUserController::class, 'destroy'])->middleware('auth')->name('agent.blocked-users.destroy');
Route::get('/agent/auto-replies', [AutoReplyController::class, 'index'])->middleware('auth')->name('agent.auto-replies');
Route::post('/agent/auto-replies', [AutoReplyController::class, 'store'])->middleware('auth')->name('agent.auto-replies.store');
Route::put('/agent/auto-replies/{autoReply}', [AutoReplyController::class, 'update'])->middleware('auth')->name('agent.auto-replies.update');
Route::delete('/agent/auto-replies/{autoReply}', [AutoReplyController::class, 'destroy'])->middleware('auth')->name('agent.auto-replies.destroy');
Route::post('/logout', function (Request $request) {
    Auth::logout();
    $request->session()->invalidate();
    $request->session()->regenerateToken();

    return redirect('/login');
})->middleware('auth')->name('logout');

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.post');
