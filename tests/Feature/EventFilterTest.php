<?php

use App\Models\Club;
use App\Models\Event;

test('the events list can be filtered by club', function () {
    $robotics = Club::factory()->create(['name' => 'Robotics Club']);
    $music = Club::factory()->create(['name' => 'Music Club']);
    Event::factory()->create(['club_id' => $robotics->id, 'title' => 'Build a robot']);
    Event::factory()->create(['club_id' => $music->id, 'title' => 'Open mic night']);

    $this->get('/events?club='.$robotics->id)
        ->assertOk()
        ->assertSee('Build a robot')
        ->assertDontSee('Open mic night');
});

test('the events list can be filtered by date', function () {
    // Dates are counted from today, so the test keeps working next year, when 2027 is in the past.
    $day = now()->addMonth()->format('Y-m-d');
    $nextDay = now()->addMonth()->addDay()->format('Y-m-d');
    Event::factory()->create(['title' => 'Morning talk', 'starts_at' => "$day 09:00"]);
    Event::factory()->create(['title' => 'Evening talk', 'starts_at' => "$day 18:30"]);
    Event::factory()->create(['title' => 'Next day talk', 'starts_at' => "$nextDay 09:00"]);

    // Both events on the 10th match, whatever their time.
    $this->get("/events?date=$day")
        ->assertOk()
        ->assertSee('Morning talk')
        ->assertSee('Evening talk')
        ->assertDontSee('Next day talk');
});

test('club and date filters work together', function () {
    $day = now()->addMonth()->format('Y-m-d');
    $nextDay = now()->addMonth()->addDay()->format('Y-m-d');
    $club = Club::factory()->create();
    Event::factory()->create(['club_id' => $club->id, 'title' => 'Right club, right day', 'starts_at' => "$day 09:00"]);
    Event::factory()->create(['club_id' => $club->id, 'title' => 'Right club, wrong day', 'starts_at' => "$nextDay 09:00"]);
    Event::factory()->create(['title' => 'Wrong club, right day', 'starts_at' => "$day 09:00"]);

    $this->get('/events?club='.$club->id."&date=$day")
        ->assertSee('Right club, right day')
        ->assertDontSee('Right club, wrong day')
        ->assertDontSee('Wrong club, right day');
});

test('a filter with no matches shows its own message', function () {
    $day = now()->addMonth()->format('Y-m-d');
    $otherDay = now()->addMonths(2)->format('Y-m-d');
    Event::factory()->create(['starts_at' => "$day 09:00"]);

    $this->get("/events?date=$otherDay")
        ->assertOk()
        ->assertSee('No events match these filters.');
});

test('page links keep the filter', function () {
    $club = Club::factory()->create();
    Event::factory()->count(10)->create(['club_id' => $club->id]);

    // 9 per page, so there is a page 2, and its link must still say club=...
    $this->get('/events?club='.$club->id)
        ->assertSee('club='.$club->id.'&amp;page=2', false);
});

test('a wrong filter value goes back to the plain events list', function () {
    $this->get('/events?club=999')
        ->assertRedirect('/events')
        ->assertSessionHasErrors('club');

    // A second bad request must not redirect to itself (that would loop forever).
    $this->get('/events?date=not-a-date')
        ->assertRedirect('/events')
        ->assertSessionHasErrors('date');
});
