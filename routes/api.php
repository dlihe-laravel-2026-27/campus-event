<?php

use App\Http\Controllers\Api\EventController;
use Illuminate\Support\Facades\Route;

// Every route in this file starts with /api, so these are /api/events and /api/events/{event}.
// apiResource is like resource, but without the create and edit routes, which only show HTML forms.
// names('api.events') gives them the names api.events.index and api.events.show, so they don't
// clash with the website's events.index and events.show.
Route::apiResource('events', EventController::class)
    ->only(['index', 'show'])
    ->names('api.events')
    // 60 requests per minute from each IP address (see AppServiceProvider).
    ->middleware('throttle:api');
