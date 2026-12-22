<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class LoginController extends Controller
{
    // Show the login form.
    public function create(): View
    {
        return view('auth.login');
    }

    // Log in.
    public function store(LoginRequest $request): RedirectResponse
    {
        // Auth::attempt() finds the user by email and checks the password against the stored hash.
        // The second argument keeps them logged in after the browser closes, if they ticked "Remember me".
        if (! Auth::attempt($request->validated(), $request->boolean('remember'))) {
            // Don't say whether the email or the password was wrong: that would tell an attacker which emails exist.
            return back()
                ->withErrors(['email' => 'These details do not match our records.'])
                ->onlyInput('email');
        }

        $request->session()->regenerate();

        // intended(): back to the page they wanted before being sent to log in, or else the events list.
        return redirect()
            ->intended(route('events.index'))
            ->with('success', 'Welcome back, '.Auth::user()->name.'!');
    }

    // Log out.
    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();

        // Throw away the session and its CSRF token, so nothing from this login can be reused.
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('home')
            ->with('success', 'You are logged out.');
    }
}
