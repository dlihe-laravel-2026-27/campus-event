<?php

namespace App\Http\Controllers;

use App\Mail\RegistrationConfirmed;
use App\Models\Event;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;

class RegistrationController extends Controller
{
    // "My events": the events the logged-in user registered for.
    public function index(): View
    {
        $events = Auth::user()
            ->registeredEvents()
            ->with('club') // the page shows each event's club, so load them all in one query
            ->orderBy('starts_at')
            ->get();

        return view('registrations.index', ['events' => $events]);
    }

    public function store(Event $event): RedirectResponse
    {
        if ($event->attendees()->where('user_id', Auth::id())->exists()) {
            return back()->with('error', 'You are already registered for this event.');
        }

        if ($event->isFull()) {
            return back()->with('error', 'Sorry, this event is full.');
        }

        // attach() adds a row to the event_user table.
        $event->attendees()->attach(Auth::id());

        // RegistrationConfirmed implements ShouldQueue, so this only adds a row to the jobs table.
        // The page doesn't wait for the email; the queue worker sends it a moment later.
        Mail::to(Auth::user())->send(new RegistrationConfirmed(Auth::user(), $event));

        return back()->with('success', 'You are registered. A confirmation email is on its way.');
    }

    public function destroy(Event $event): RedirectResponse
    {
        // detach() removes the row from event_user. If there is no row, it does nothing.
        $event->attendees()->detach(Auth::id());

        return back()->with('success', 'Your registration is cancelled.');
    }
}
