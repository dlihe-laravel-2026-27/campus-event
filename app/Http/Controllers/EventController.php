<?php

namespace App\Http\Controllers;

use App\Models\Event;
use Illuminate\View\View;

class EventController extends Controller
{
    public function index(): View
    {
        // with('club') loads every event's club in one extra query, instead of one query per event.
        $events = Event::with('club')
            ->orderBy('starts_at')
            ->paginate(9);

        return view('events.index', ['events' => $events]);
    }

    public function create(): View
    {
        return view('events.create');
    }
}
