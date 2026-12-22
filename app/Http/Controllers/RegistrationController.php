<?php

namespace App\Http\Controllers;

use App\Models\Event;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class RegistrationController extends Controller
{
    // "My events": the events the current student registered for.
    public function index(): View
    {
        $events = $this->currentStudent()
            ->registeredEvents()
            ->with('club') // the page shows each event's club, so load them all in one query
            ->orderBy('starts_at')
            ->get();

        return view('registrations.index', ['events' => $events]);
    }

    public function store(Event $event): RedirectResponse
    {
        $student = $this->currentStudent();

        if ($event->attendees()->where('user_id', $student->id)->exists()) {
            return back()->with('error', 'You are already registered for this event.');
        }

        if ($event->isFull()) {
            return back()->with('error', 'Sorry, this event is full.');
        }

        // attach() adds a row to the event_user table.
        $event->attendees()->attach($student->id);

        return back()->with('success', 'You are registered. See you there!');
    }

    public function destroy(Event $event): RedirectResponse
    {
        // detach() removes the row from event_user. If there is no row, it does nothing.
        $event->attendees()->detach($this->currentStudent()->id);

        return back()->with('success', 'Your registration is cancelled.');
    }
}
