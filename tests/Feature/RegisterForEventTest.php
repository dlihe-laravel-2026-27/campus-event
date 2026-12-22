<?php

use App\Actions\RegisterForEvent;
use App\Exceptions\RegistrationException;
use App\Mail\RegistrationConfirmed;
use App\Models\Event;
use App\Models\User;
use Illuminate\Support\Facades\Mail;

// These tests call the Action directly: no browser request, no controller, no login.

test('it registers the user and queues the email', function () {
    Mail::fake();
    $user = User::factory()->create();
    $event = Event::factory()->create(['capacity' => 10]);

    // app() asks Laravel for the object, the same way the controller gets it.
    app(RegisterForEvent::class)->handle($user, $event);

    expect($event->attendees()->whereKey($user->id)->exists())->toBeTrue();
    Mail::assertQueued(RegistrationConfirmed::class, fn ($mail) => $mail->hasTo($user->email));
});

test('it refuses a second registration', function () {
    Mail::fake();
    $user = User::factory()->create();
    $event = Event::factory()->create(['capacity' => 10]);
    $event->attendees()->attach($user->id);

    app(RegisterForEvent::class)->handle($user, $event);
})->throws(RegistrationException::class, 'You are already registered for this event.');

test('it refuses when the event is full, and sends no email', function () {
    Mail::fake();
    $event = Event::factory()->create(['capacity' => 1]);
    $event->attendees()->attach(User::factory()->create());
    $user = User::factory()->create();

    // expect(fn) ->toThrow() lets us check more things after the exception.
    expect(fn () => app(RegisterForEvent::class)->handle($user, $event))
        ->toThrow(RegistrationException::class, 'Sorry, this event is full.');

    expect($event->attendees()->count())->toBe(1);
    Mail::assertNothingQueued();
});
