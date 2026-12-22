<?php

namespace App\Http\Controllers;

use App\Models\User;

abstract class Controller
{
    // TEMPORARY until M5: there is no login yet, so we always act as the seeded student.
    // Every controller can call $this->currentStudent(). M5 replaces it with the logged-in user.
    protected function currentStudent(): User
    {
        return User::where('email', 'student@example.com')->firstOrFail();
    }
}
