<?php

namespace App\Actions;

use App\Exceptions\RegistrationException;
use App\Mail\RegistrationConfirmed;
use App\Models\Event;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

// An Action class does one job. This one registers a user for an event, with every rule
// that belongs to it. Any part of the app that registers someone calls this class,
// so the rules are written once.
class RegisterForEvent
{
    /**
     * @throws RegistrationException when the user is already registered or the event is full.
     */
    public function handle(User $user, Event $event): void
    {
        // A transaction runs these queries as one unit: if anything fails, none of them count.
        DB::transaction(function () use ($user, $event) {
            // lockForUpdate() makes a second registration for this event wait here until
            // the first one is finished. Without it, two students clicking Register on the
            // last place at the same moment could both pass the "full?" check below.
            $event = Event::whereKey($event->id)->lockForUpdate()->firstOrFail();

            if ($event->attendees()->where('user_id', $user->id)->exists()) {
                throw new RegistrationException('You are already registered for this event.');
            }

            if ($event->isFull()) {
                throw new RegistrationException('Sorry, this event is full.');
            }

            $event->attendees()->attach($user->id);
        });

        // Only reached when the transaction above succeeded. The email is queued (M7).
        Mail::to($user)->send(new RegistrationConfirmed($user, $event));
    }
}
