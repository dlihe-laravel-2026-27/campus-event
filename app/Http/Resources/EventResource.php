<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

// An API Resource decides exactly what an event looks like in the JSON.
// Only the fields listed here are sent. Everything else stays private: user_id, club_id,
// poster_path (the path on our disk), created_at and updated_at.
class EventResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        // Inside a resource, $this->title means the event's title.
        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'venue' => $this->venue,
            // toIso8601String() gives a standard format other programs understand: 2027-01-15T10:00:00+00:00
            'starts_at' => $this->starts_at->toIso8601String(),
            'capacity' => $this->capacity,
            // whenCounted: only included when the controller used withCount('attendees').
            'registered' => $this->whenCounted('attendees'),
            // The club's name instead of club_id. The controller loads the club with with('club').
            'club' => $this->club->name,
            // A full address the app can open, or null when there is no poster.
            'poster_url' => $this->poster_path ? Storage::disk('public')->url($this->poster_path) : null,
        ];
    }
}
