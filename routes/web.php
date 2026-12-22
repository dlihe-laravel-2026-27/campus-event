<?php

use App\Http\Controllers\ClubController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\PageController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PageController::class, 'home'])->name('home');
Route::get('/about', [PageController::class, 'about'])->name('about');

// One line creates all 7 routes: events.index, create, store, show, edit, update and destroy.
Route::resource('events', EventController::class);
Route::resource('clubs', ClubController::class);
