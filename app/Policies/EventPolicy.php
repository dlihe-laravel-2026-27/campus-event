<?php

namespace App\Policies;

use App\Models\Event;
use App\Models\User;

// Laravel finds this policy by its name: EventPolicy is for the Event model.
// Each method answers one question with true (allowed) or false (403 Forbidden).
// Viewing events needs no method here: everyone, guests included, may do that.
class EventPolicy
{
    /**
     * Can this user create events? Organizers and admins can, students cannot.
     * There is no $event here, because the event doesn't exist yet.
     */
    public function create(User $user): bool
    {
        return $user->isOrganizer() || $user->isAdmin();
    }

    /**
     * Can this user edit this event? Only the organizer who created it, or an admin.
     */
    public function update(User $user, Event $event): bool
    {
        return $user->id === $event->user_id || $user->isAdmin();
    }

    /**
     * Can this user delete this event? The same people who can edit it.
     */
    public function delete(User $user, Event $event): bool
    {
        return $this->update($user, $event);
    }
}
