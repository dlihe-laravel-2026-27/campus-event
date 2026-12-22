<?php

namespace App\Http\Controllers;

use App\Http\Requests\EventRequest;
use App\Models\Club;
use App\Models\Event;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class EventController extends Controller
{
    public function index(): View
    {
        // with('club') loads every event's club in one extra query, instead of one query per event.
        // withCount('attendees') adds attendees_count to each event, counted in the same query.
        $events = Event::with('club')
            ->withCount('attendees')
            ->orderBy('starts_at')
            ->paginate(9);

        return view('events.index', ['events' => $events]);
    }

    public function create(): View
    {
        return view('events.create', [
            'clubs' => Club::orderBy('name')->get(),
        ]);
    }

    // EventRequest checks the form before this method runs. If anything is wrong,
    // Laravel sends the user back to the form with the errors and what they typed.
    public function store(EventRequest $request): RedirectResponse
    {
        $data = $request->validated();

        // TEMPORARY until M5: there is no login yet, so every event belongs to the seeded organizer.
        // M5 replaces this line with: $data['user_id'] = auth()->id();
        $data['user_id'] = User::where('email', 'organizer@example.com')->firstOrFail()->id;

        $event = Event::create($data);

        return redirect()
            ->route('events.show', $event)
            ->with('success', 'Event created.');
    }

    // Route model binding: Laravel finds the event from the {event} in the URL,
    // or shows a 404 page if there is no event with that id.
    public function show(Event $event): View
    {
        // loadCount() is withCount() for a model we already have: it adds attendees_count.
        $event->loadCount('attendees');

        return view('events.show', [
            'event' => $event,
            'isRegistered' => $event->attendees()->where('user_id', $this->currentStudent()->id)->exists(),
        ]);
    }

    public function edit(Event $event): View
    {
        return view('events.edit', [
            'event' => $event,
            'clubs' => Club::orderBy('name')->get(),
        ]);
    }

    public function update(EventRequest $request, Event $event): RedirectResponse
    {
        $event->update($request->validated());

        return redirect()
            ->route('events.show', $event)
            ->with('success', 'Event updated.');
    }

    public function destroy(Event $event): RedirectResponse
    {
        $event->delete();

        return redirect()
            ->route('events.index')
            ->with('success', 'Event deleted.');
    }
}
