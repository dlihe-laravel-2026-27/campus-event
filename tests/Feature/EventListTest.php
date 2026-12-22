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

test('past events are not shown', function () {
    Event::factory()->create(['title' => 'Last week\'s talk', 'starts_at' => now()->subWeek()]);
    Event::factory()->create(['title' => 'Next week\'s talk', 'starts_at' => now()->addWeek()]);

    $this->get('/events')
        ->assertSee('Next week&#039;s talk', false)
        ->assertDontSee('Last week&#039;s talk', false);

    // The API uses the same scope.
    $this->getJson('/api/events')
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.title', 'Next week\'s talk');
});
