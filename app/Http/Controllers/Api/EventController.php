<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\EventResource;
use App\Models\Event;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

// A separate controller for the API: the website's EventController returns HTML views,
// this one returns JSON. Same models, different output.
class EventController extends Controller
{
    // GET /api/events
    public function index(): AnonymousResourceCollection
    {
        // The same query as the website. with('club') matters even more here:
        // EventResource reads $this->club->name for every event.
        $events = Event::upcoming()
            ->with('club')
            ->withCount('attendees')
            ->orderBy('starts_at')
            ->paginate(10);

        // collection() runs EventResource on every event, and adds "links" and "meta"
        // with the page numbers, because $events is paginated.
        return EventResource::collection($events);
    }

    // GET /api/events/{event}
    // Route model binding works here too. An unknown id gives a 404 as JSON, not an HTML page
    // (see shouldRenderJsonWhen in bootstrap/app.php).
    public function show(Event $event): EventResource
    {
        $event->load('club')->loadCount('attendees');

        return new EventResource($event);
    }
}
