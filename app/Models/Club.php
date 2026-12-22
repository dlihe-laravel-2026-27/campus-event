<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Club extends Model
{
    /** @use HasFactory<\Database\Factories\ClubFactory> */
    use HasFactory;

    // Only these columns can be filled with Club::create([...]) or $club->update([...]).
    protected $fillable = [
        'name',
        'slug',
        'description',
    ];

    // Route model binding finds clubs by slug, so URLs read /clubs/robotics-club instead of /clubs/1.
    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function events(): HasMany
    {
        return $this->hasMany(Event::class);
    }
}
