<?php

namespace App\Policies;

use App\Models\Club;
use App\Models\User;

// Any logged-in user may look at the clubs, so there is no viewAny or view method.
// Only admins may create, edit or delete them.
class ClubPolicy
{
    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, Club $club): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, Club $club): bool
    {
        return $user->isAdmin();
    }
}
