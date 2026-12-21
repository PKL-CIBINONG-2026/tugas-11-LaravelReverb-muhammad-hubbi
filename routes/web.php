<?php

use App\Http\Controllers\AuthController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/agent/inbox', fn () => view('agent-dashboard'))->middleware(['auth']);

Route::get('/login', [AuthController::class, 'showLogin'])->name('login.get');
Route::post('/login', [AuthController::class, 'Login'])->name('login.post');

Route::get('/sanctum/csrf-cookie', fn () => response()->noContent());
