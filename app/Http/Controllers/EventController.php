<?php

namespace App\Http\Controllers;

use App\Http\Requests\EventFilterRequest;
use App\Http\Requests\EventRequest;
use App\Models\Club;
use App\Models\Event;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class EventController extends Controller
{
    // The filter form uses GET, so its values arrive in the URL: /events?club=2&date=2027-01-15.
    // Anyone can type a URL, so EventFilterRequest checks the values like any other form.
    public function index(EventFilterRequest $request): View
    {
        // with('club') loads every event's club in one extra query, instead of one query per event.
        // withCount('attendees') adds attendees_count to each event, counted in the same query.
        // when() adds its part of the query only if the first argument is true, here: if that filter was filled in.
        $events = Event::upcoming() // past events are not shown (see the scope in the Event model)
            ->with('club')
            ->withCount('attendees')
            ->when($request->filled('club'), function ($query) use ($request) {
                $query->where('club_id', $request->input('club'));
            })
            ->when($request->filled('date'), function ($query) use ($request) {
                // whereDate compares only the day, so an event at 14:00 on that day matches.
                $query->whereDate('starts_at', $request->input('date'));
            })
            ->orderBy('starts_at')
            ->paginate(9)
            // Keeps ?club=...&date=... in the page links, so page 2 is still filtered.
            ->withQueryString();

        return view('events.index', [
            'events' => $events,
            'clubs' => Club::orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        // Asks EventPolicy::create(). If it returns false, Laravel stops here with 403 Forbidden.
        // Event::class is passed because there is no event yet, only the kind of thing to create.
        Gate::authorize('create', Event::class);

        return view('events.create', [
            'clubs' => Club::orderBy('name')->get(),
        ]);
    }

    // EventRequest checks who may send the form, then checks the form, before this method runs. If anything is wrong,
    // Laravel sends the user back to the form with the errors and what they typed.
    public function store(EventRequest $request): RedirectResponse
    {
        // Everything except the file itself: the database stores the file's path, not the file.
        $data = $request->safe()->except('poster');

        // The logged-in user is the organizer. It is set here, never taken from the form.
        $data['user_id'] = Auth::id();

        if ($request->hasFile('poster')) {
            // Saves the file in storage/app/public/posters with a random name,
            // and returns its path, such as "posters/aB3dE5....jpg".
            $data['poster_path'] = $request->file('poster')->store('posters', 'public');
        }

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
            // Guests are never registered. Auth::check() is true only when someone is logged in.
            'isRegistered' => Auth::check() && $event->attendees()->where('user_id', Auth::id())->exists(),
        ]);
    }

    public function edit(Event $event): View
    {
        // Asks EventPolicy::update() about this event. Hiding the Edit button is not enough:
        // anyone can still type /events/5/edit into the address bar.
        Gate::authorize('update', $event);

        return view('events.edit', [
            'event' => $event,
            'clubs' => Club::orderBy('name')->get(),
        ]);
    }

    public function update(EventRequest $request, Event $event): RedirectResponse
    {
        $data = $request->safe()->except('poster');

        // Remember the old poster, so we can delete its file once the new one is saved.
        $oldPosterPath = $event->poster_path;

        if ($request->hasFile('poster')) {
            $data['poster_path'] = $request->file('poster')->store('posters', 'public');
        }

        $event->update($data);

        // Only when a new poster was uploaded. Without this, every replaced poster
        // would stay in the storage folder forever.
        if ($request->hasFile('poster') && $oldPosterPath) {
            Storage::disk('public')->delete($oldPosterPath);
        }

        return redirect()
            ->route('events.show', $event)
            ->with('success', 'Event updated.');
    }

    public function destroy(Event $event): RedirectResponse
    {
        Gate::authorize('delete', $event);

        if ($event->poster_path) {
            Storage::disk('public')->delete($event->poster_path);
        }

        $event->delete();

        return redirect()
            ->route('events.index')
            ->with('success', 'Event deleted.');
    }
}
