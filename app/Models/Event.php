<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Event extends Model
{
    /** @use HasFactory<\Database\Factories\EventFactory> */
    use HasFactory;

    protected $fillable = [
        'club_id',
        'user_id',
        'title',
        'description',
        'venue',
        'starts_at',
        'capacity',
        'poster_path',
    ];

    protected function casts(): array
    {
        return [
            // Turns starts_at into a date object, so we can call ->format() on it.
            'starts_at' => 'datetime',
        ];
    }

    public function club(): BelongsTo
    {
        return $this->belongsTo(Club::class);
    }

    // The method is called organizer, not user, so we tell Laravel the column is user_id.
    public function organizer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    // The students registered for this event, through the event_user pivot table.
    // withTimestamps() fills created_at and updated_at on the pivot row, so we know when they registered.
    public function attendees(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->withTimestamps();
    }

    public function isFull(): bool
    {
        // null capacity means unlimited, so the event is never full.
        return $this->capacity !== null && $this->attendees()->count() >= $this->capacity;
    }
}
