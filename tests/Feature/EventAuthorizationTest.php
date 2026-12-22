<?php

use App\Models\Event;
use App\Models\User;

test('a student cannot edit someone else\'s event', function () {
    $organizer = User::factory()->create(['role' => 'organizer']);
    $event = Event::factory()->create(['user_id' => $organizer->id, 'title' => 'Original title']);
    $student = User::factory()->create();

    // Opening the edit form is forbidden...
    $this->actingAs($student)
        ->get("/events/{$event->id}/edit")
        ->assertForbidden(); // 403

    // ...and so is sending the form directly, without the page.
    $this->actingAs($student)
        ->put("/events/{$event->id}", [
            'club_id' => $event->club_id,
            'title' => 'Hacked title',
            'description' => $event->description,
            'venue' => $event->venue,
            'starts_at' => now()->addWeek()->format('Y-m-d\TH:i'),
        ])
        ->assertForbidden();

    // fresh() reloads the event from the database: the title did not change.
    expect($event->fresh()->title)->toBe('Original title');
});

// The test above would also pass if NOBODY could edit events. This one proves the
// 403 really comes from the rule "only the organizer", not from a broken edit page.
test('the organizer can edit their own event', function () {
    $organizer = User::factory()->create(['role' => 'organizer']);
    $event = Event::factory()->create(['user_id' => $organizer->id]);

    $this->actingAs($organizer)
        ->get("/events/{$event->id}/edit")
        ->assertOk();
});
