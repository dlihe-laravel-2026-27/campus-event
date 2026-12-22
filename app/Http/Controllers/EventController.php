<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class EventController extends Controller
{
    public function index(): View
    {
        // Hard-coded for now. In M2 these come from the database.
        $events = [
            [
                'id' => 1,
                'title' => 'Intro to Robotics Workshop',
                'club' => 'Robotics Club',
                'venue' => 'Lab 2, Science Block',
                'starts_at' => '2027-01-15 10:00',
                'capacity' => 30,
            ],
            [
                'id' => 2,
                'title' => 'Open Mic Night',
                'club' => 'Music Club',
                'venue' => 'Main Auditorium',
                'starts_at' => '2027-01-22 18:30',
                'capacity' => null, // null means there is no limit
            ],
            [
                'id' => 3,
                'title' => 'Debate: Should Homework Be Optional?',
                'club' => 'Debate Society',
                'venue' => 'Room 101',
                'starts_at' => '2027-02-03 14:00',
                'capacity' => 50,
            ],
        ];

        return view('events.index', ['events' => $events]);
    }

    public function create(): View
    {
        return view('events.create');
    }
}
