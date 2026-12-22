<?php

use App\Http\Controllers\ClubController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RegisterController;
use App\Http\Controllers\RegistrationController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PageController::class, 'home'])->name('home');
Route::get('/about', [PageController::class, 'about'])->name('about');

// Only for visitors who are NOT logged in. A logged-in user is sent away from these pages.
Route::middleware('guest')->group(function () {
    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    // throttle:register and throttle:login are named rate limiters, set up in AppServiceProvider.
    Route::post('/register', [RegisterController::class, 'store'])->middleware('throttle:register');

    // The auth middleware sends guests to the route named "login", so this name matters.
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    // 5 attempts per minute for each email, which slows down password guessing.
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:login');
});

// Only for logged-in users. Guests are sent to the login page.
Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    // One profile per user, always the logged-in user's, so there is no {id} in these URLs.
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');

    // These must come BEFORE the public events routes below. Otherwise /events/create
    // would match /events/{event} first, and Laravel would look for an event with the id "create".
    Route::resource('events', EventController::class)->except(['index', 'show']);
    Route::resource('clubs', ClubController::class);

    Route::get('/my-events', [RegistrationController::class, 'index'])->name('registrations.index');
    // Same URL, different methods: POST registers, DELETE cancels.
    Route::post('/events/{event}/registration', [RegistrationController::class, 'store'])->name('registrations.store');
    Route::delete('/events/{event}/registration', [RegistrationController::class, 'destroy'])->name('registrations.destroy');
});

// Everyone, guests included, can browse events.
Route::resource('events', EventController::class)->only(['index', 'show']);
