<?php

namespace App\Http\Controllers;

use App\Http\Requests\RegisterRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class RegisterController extends Controller
{
    public function create(): View
    {
        return view('auth.register');
    }

    public function store(RegisterRequest $request): RedirectResponse
    {
        // validated() has only name, email and password. The role column's default makes them a student.
        // The password is hashed automatically, by the 'hashed' cast in the User model.
        $user = User::create($request->validated());

        // Log the new user straight in, so they don't have to type their details again.
        Auth::login($user);

        // A new session id after logging in, so an old, possibly stolen, session id stops working.
        $request->session()->regenerate();

        return redirect()
            ->route('events.index')
            ->with('success', 'Welcome, '.$user->name.'! Your account is ready.');
    }
}
