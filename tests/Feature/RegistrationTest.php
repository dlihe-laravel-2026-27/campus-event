<?php

use App\Mail\RegistrationConfirmed;
use App\Models\Event;
use App\Models\User;
use Illuminate\Support\Facades\Mail;

test('a student can register for an event', function () {
    // Mail::fake() catches emails instead of sending them, so we can check them.
    Mail::fake();
    $student = User::factory()->create(); // role is "student" by default
    $event = Event::factory()->create(['capacity' => 10]);

    // actingAs() logs the student in for this request.
    $response = $this->actingAs($student)->post("/events/{$event->id}/registration");

    $response->assertRedirect();
    $response->assertSessionHas('success');
    // Looks for this exact row in the event_user table.
    $this->assertDatabaseHas('event_user', [
        'event_id' => $event->id,
        'user_id' => $student->id,
    ]);
    Mail::assertQueued(RegistrationConfirmed::class);
});

test('a student cannot register for the same event twice', function () {
    $student = User::factory()->create();
    $event = Event::factory()->create(['capacity' => 10]);

    // The first registration works...
    $this->actingAs($student)->post("/events/{$event->id}/registration");

    // ...the second one is refused with an error message.
    $response = $this->actingAs($student)->post("/events/{$event->id}/registration");

    $response->assertSessionHas('error', 'You are already registered for this event.');
    // Still only one row, not two.
    expect($event->attendees()->count())->toBe(1);
});

test('a student cannot register when the event is full', function () {
    $event = Event::factory()->create(['capacity' => 2]);
    // Fill both places with two other students.
    $event->attendees()->attach(User::factory()->count(2)->create());
    $student = User::factory()->create();

    $response = $this->actingAs($student)->post("/events/{$event->id}/registration");

    $response->assertSessionHas('error', 'Sorry, this event is full.');
    $this->assertDatabaseMissing('event_user', [
        'event_id' => $event->id,
        'user_id' => $student->id,
    ]);
    expect($event->attendees()->count())->toBe(2);
});
