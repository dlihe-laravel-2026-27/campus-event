<?php

namespace Database\Seeders;

use App\Models\Club;
use App\Models\Event;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     * Every seeded user's password is "password" (set in UserFactory).
     */
    public function run(): void
    {
        // Factories may set role even though it isn't in $fillable: they are code we trust, not a form.
        User::factory()->create([
            'name' => 'Ada Admin',
            'email' => 'admin@example.com',
            'role' => 'admin',
        ]);

        $organizer = User::factory()->create([
            'name' => 'Olivia Organizer',
            'email' => 'organizer@example.com',
            'role' => 'organizer',
        ]);

        $clubs = collect([
            Club::create(['name' => 'Robotics Club', 'slug' => 'robotics-club', 'description' => 'Build and program robots.']),
            Club::create(['name' => 'Music Club', 'slug' => 'music-club', 'description' => 'Jam sessions, concerts and open mics.']),
            Club::create(['name' => 'Debate Society', 'slug' => 'debate-society', 'description' => 'Weekly debates on current topics.']),
        ]);

        // 20 events by our organizer. The fn () runs once per event, so each one gets a random club.
        $events = Event::factory()->count(20)->create([
            'user_id' => $organizer->id,
            'club_id' => fn () => $clubs->random()->id,
        ]);

        // A student to log in as. Registered for 2 events, so "My events" isn't empty.
        $student = User::factory()->create([
            'name' => 'Sam Student',
            'email' => 'student@example.com',
        ]);
        $student->registeredEvents()->attach($events->random(2));

        // 8 more students, each registered for 3 random events, so the counts aren't all zero.
        // At most 9 people per event, and the smallest capacity is 10, so no event is over capacity.
        User::factory()->count(8)->create()->each(function (User $user) use ($events) {
            $user->registeredEvents()->attach($events->random(3));
        });
    }
}
