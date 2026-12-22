<?php

namespace App\Http\Controllers;

use App\Actions\RegisterForEvent;
use App\Exceptions\RegistrationException;
use App\Models\Event;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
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

    // Laravel creates the RegisterForEvent object for us, because it is a parameter here.
    public function store(Event $event, RegisterForEvent $registerForEvent): RedirectResponse
    {
        // The Action does the work and the rules. The controller only deals with the web:
        // who is logged in, where to go next and which message to show.
        try {
            $registerForEvent->handle(Auth::user(), $event);
        } catch (RegistrationException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'You are registered. A confirmation email is on its way.');
    }

    public function destroy(Event $event): RedirectResponse
    {
        // detach() removes the row from event_user. If there is no row, it does nothing.
        $event->attendees()->detach(Auth::id());

        return back()->with('success', 'Your registration is cancelled.');
    }
}
