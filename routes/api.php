<?php

use App\Http\Controllers\AgentChatController;
use App\Http\Controllers\AutoReplyController;
use App\Http\Controllers\GuestBlockingController;
use App\Http\Controllers\GuestChatController;
use App\Http\Middleware\AuthenticateGuest;
use Illuminate\Support\Facades\Route;

Route::prefix('chat')->group(function (): void {
    Route::post('conversations', [GuestChatController::class, 'start'])->middleware(AuthenticateGuest::class.':true')->middleware('throttle:10,1');
    Route::get('conversations/current', [GuestChatController::class, 'current'])->middleware(AuthenticateGuest::class);
    Route::get('conversations/{uuid}', [GuestChatController::class, 'show'])->middleware(AuthenticateGuest::class);
    Route::get('conversations/{uuid}/messages', [GuestChatController::class, 'messages'])->middleware(AuthenticateGuest::class);
    Route::post('conversations/{uuid}/messages', [GuestChatController::class, 'send'])->middleware([AuthenticateGuest::class, 'throttle:10,1']);
    Route::post('session/revoke', [GuestChatController::class, 'revoke'])->middleware(AuthenticateGuest::class);
});

Route::prefix('agent')->middleware(['auth'])->group(function (): void {
    Route::get('conversations', [AgentChatController::class, 'index']);
    Route::get('conversations/history', [AgentChatController::class, 'history']);
    Route::get('conversations/{uuid}', [AgentChatController::class, 'show']);
    Route::get('conversations/{uuid}/messages', [AgentChatController::class, 'messages']);
    Route::post('conversations/{uuid}/assign', [AgentChatController::class, 'assign']);
    Route::post('conversations/{uuid}/transfer', [AgentChatController::class, 'transfer']);
    Route::post('conversations/{uuid}/messages', [AgentChatController::class, 'send'])->middleware('throttle:30,1');
    Route::post('conversations/{uuid}/close', [AgentChatController::class, 'close']);
    Route::post('guests/{guestIdentity}/block', [GuestBlockingController::class, 'block']);
    Route::post('guests/{guestIdentity}/unblock', [GuestBlockingController::class, 'unblock']);
    Route::get('guests/{guestIdentity}/blocking-history', [GuestBlockingController::class, 'history']);
});

Route::prefix('admin/auto-reply-rules')->middleware(['auth', 'can:manage-chat'])->group(function (): void {
    Route::get('/', [AutoReplyController::class, 'index']);
    Route::post('/', [AutoReplyController::class, 'store']);
    Route::get('{autoReplyRule}', [AutoReplyController::class, 'show']);
    Route::put('{autoReplyRule}', [AutoReplyController::class, 'update']);
    Route::delete('{autoReplyRule}', [AutoReplyController::class, 'destroy']);
});
