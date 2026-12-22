<?php

namespace App\Http\Controllers;

use App\Http\Requests\PasswordRequest;
use App\Http\Requests\ProfileRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

// There is no {user} in these URLs. Every method works on Auth::user(), the person who is
// logged in, so nobody can open or change someone else's profile by changing a number in the URL.
class ProfileController extends Controller
{
    public function edit(): View
    {
        return view('profile.edit', ['user' => Auth::user()]);
    }

    public function update(ProfileRequest $request): RedirectResponse
    {
        Auth::user()->update($request->validated());

        return redirect()
            ->route('profile.edit')
            ->with('success', 'Your details are saved.');
    }

    public function updatePassword(PasswordRequest $request): RedirectResponse
    {
        // The "hashed" cast on the User model hashes the new password before it is saved.
        Auth::user()->update([
            'password' => $request->validated('password'),
        ]);

        return redirect()
            ->route('profile.edit')
            ->with('success', 'Your password is changed.');
    }
}
