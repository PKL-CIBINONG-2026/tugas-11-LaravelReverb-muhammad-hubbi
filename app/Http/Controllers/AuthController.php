<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View
    {
        return view('Login');
    }

    public function Login(Request $request)
    {
        $data = $request->validate([
            'email' => 'required|string|email|exists:users,email',
            'password' => 'required|string',
        ], [
            'email.exists' => 'Email tidak ditemukan',
        ]);

        if (Auth::attempt($data)) {
            $request->session()->regenerate();

            return redirect('/agent/inbox');
        }

        return back()->withErrors([
            'email' => 'Email atau password salah',
        ])->onlyInput('email');
    }
}
