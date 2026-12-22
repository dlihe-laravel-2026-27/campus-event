<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    // 'role' is NOT in this list on purpose. Even if someone adds a role field to the
    // registration form in their browser, User::create() ignores it.
    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    // These are never included when a user is turned into an array or JSON.
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    // Small helpers, so policies and views read like English: $user->isAdmin().
    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isOrganizer(): bool
    {
        return $this->role === 'organizer';
    }

    // The events this user created as an organizer.
    public function organizedEvents(): HasMany
    {
        return $this->hasMany(Event::class);
    }

    // The events this user registered for, through the event_user pivot table.
    public function registeredEvents(): BelongsToMany
    {
        return $this->belongsToMany(Event::class)->withTimestamps();
    }
}
