<?php

use App\Models\Event;

test('a guest can see the events list', function () {
    // Arrange: make 3 events. The factory also makes a club and an organizer for each.
    $events = Event::factory()->count(3)->create();

    // Act: visit the page without logging in.
    $response = $this->get('/events');

    // Assert: the page loads and shows every event's title and club.
    $response->assertOk();
    foreach ($events as $event) {
        $response->assertSee($event->title);
        $response->assertSee($event->club->name);
    }
});

test('the events list shows a message when there are no events', function () {
    $this->get('/events')
        ->assertOk()
        ->assertSee('There are no upcoming events yet.');
});
