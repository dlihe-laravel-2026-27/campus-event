# M4 Relationships and registration

**Day 6**

Students can register for events and cancel. An event can have many students, and a student can register for many events: a **many-to-many** relationship. We store it in a pivot table, show "12 / 30 registered", block duplicate and over-capacity registrations, and avoid the N+1 query problem.

## Concepts covered

- **Many-to-many relationships** and **pivot tables**.
- **A unique constraint on two columns**, so the database itself refuses duplicates.
- **`belongsToMany`**, **`attach()`** and **`detach()`**.
- **Counting related rows**: `withCount()` and `loadCount()`.
- **The N+1 problem** and **eager loading** with `with()`.
- **`back()`** redirects, and an **error** flash message next to the success one.
- **Custom routes** next to resource routes.

## Walkthrough (teaching order)

### 1. `database/migrations/xxxx_create_event_user_table.php`

```bash
php artisan make:migration create_event_user_table
```

```php
Schema::create('event_user', function (Blueprint $table) {
    $table->id();
    $table->foreignId('event_id')->constrained()->cascadeOnDelete();
    $table->foreignId('user_id')->constrained()->cascadeOnDelete();
    $table->timestamps();

    $table->unique(['event_id', 'user_id']);
});
```

- **Why a third table?** An event can't have a single `user_id` column for attendees, because there are many attendees. A user can't have an `event_id` column either. So each registration is its own row: "user 5 is registered for event 12".
- **The name `event_user`** follows Laravel's rule: the two model names, singular, in alphabetical order. Laravel then finds the table without being told.
- **`unique(['event_id', 'user_id'])`**: the *pair* must be unique. User 5 can register for many events, and event 12 can have many users, but "user 5 + event 12" can only exist once. Even if our PHP check had a bug, the database would refuse the duplicate.
- `cascadeOnDelete()` on both: deleting an event or a user also deletes their registrations.

### 2. The relationships: `Event.php` and `User.php`

```php
// Event.php
public function attendees(): BelongsToMany
{
    return $this->belongsToMany(User::class)->withTimestamps();
}

// User.php
public function registeredEvents(): BelongsToMany
{
    return $this->belongsToMany(Event::class)->withTimestamps();
}
```

- `belongsToMany` is used on **both** sides. There's no `hasMany` here, because neither table holds the other's id.
- Laravel works out the table (`event_user`) and the columns (`event_id`, `user_id`) from the model names. Our method names (`attendees`, `registeredEvents`) can be anything readable.
- `withTimestamps()` fills `created_at` on the pivot row, so we know *when* someone registered.

`Event` also gets a small helper:

```php
public function isFull(): bool
{
    return $this->capacity !== null && $this->attendees()->count() >= $this->capacity;
}
```

`null` capacity means unlimited, so such an event is never full.

### 3. `database/seeders/DatabaseSeeder.php`

- **Sam Student** (`student@example.com`) is registered for 2 events, so "My events" has something to show.
- 8 more students each register for 3 random events, so the counts aren't all zero.
- `attach($events->random(3))` adds 3 pivot rows at once.
- At most 9 people end up on one event, and the smallest seeded capacity is 10, so no event starts over capacity.

```bash
php artisan migrate:fresh --seed
```

### 4. `app/Http/Controllers/Controller.php`: the temporary student

```php
// TEMPORARY until M5 ...
protected function currentStudent(): User
{
    return User::where('email', 'student@example.com')->firstOrFail();
}
```

There's no login yet, so "who is registering?" has no real answer. Every controller extends `Controller`, so they can all call `$this->currentStudent()`. Keeping it in **one place** means M5 changes one method, not every controller. If Sam doesn't exist (you forgot to re-seed), `firstOrFail()` shows a 404.

### 5. Routes and `RegistrationController`

```php
Route::get('/my-events', [RegistrationController::class, 'index'])->name('registrations.index');
Route::post('/events/{event}/registration', [RegistrationController::class, 'store'])->name('registrations.store');
Route::delete('/events/{event}/registration', [RegistrationController::class, 'destroy'])->name('registrations.destroy');
```

- Registering *creates* a registration, so it's POST to `store()`. Cancelling *deletes* it, so it's DELETE to `destroy()`. Same URL, different method.
- `{event}` still uses route model binding.

**`store()`**, read it from top to bottom:

```php
if ($event->attendees()->where('user_id', $student->id)->exists()) {
    return back()->with('error', 'You are already registered for this event.');
}

if ($event->isFull()) {
    return back()->with('error', 'Sorry, this event is full.');
}

$event->attendees()->attach($student->id);

return back()->with('success', 'You are registered. See you there!');
```

- **Check, then act.** Each check returns early with an error message, so the "happy path" stays at the bottom, not nested inside `if`s.
- `back()` returns to the page the button was on: the event page or "My events".
- `attach($id)` inserts the pivot row. `detach($id)` deletes it, and does nothing if there isn't one.
- **Why check for duplicates when the database already refuses them?** Without the check, the user would see a crash page with a SQL error instead of a friendly message.

### 6. `components/layout.blade.php`

- A red `alert-danger` for `session('error')`, under the green success alert.
- A **My events** link in the navbar.

### 7. Event page: `EventController@show` and `events/show.blade.php`

```php
$event->loadCount('attendees');

return view('events.show', [
    'event' => $event,
    'isRegistered' => $event->attendees()->where('user_id', $this->currentStudent()->id)->exists(),
]);
```

- `loadCount('attendees')` adds `$event->attendees_count`, counted by the database without loading the attendees.
- `isRegistered` decides which button to show.

The view shows "12 / 30" with a red **Full** badge when it's full, or "12 (no limit)". Then one of three things:

| Situation | Shown |
|---|---|
| Already registered | "You are registered" badge + **Cancel registration** |
| Not registered, event full | A disabled **Event full** button |
| Not registered, places left | A green **Register** button |

The view decides "full" from `attendees_count`, which is already loaded, so it adds no query. `isFull()` runs a fresh count, which is what we want in the controller at the moment someone registers.

**New Bootstrap classes:** `btn-success` (green button), `btn-sm` (small button), `bg-success` and `bg-danger` (green and red badges), `me-2` (margin on the end/right side), `pt-3` (padding on top).

### 8. Events list: `EventController@index`: the N+1 problem

The cards now show "Registered: 3 / 30". The tempting way is `{{ $event->attendees->count() }}` in the loop. **Count the queries:**

- 1 query for the 9 events
- \+ 1 query **per card** to load its attendees = 9 more

That's **N+1** queries (N = the number of cards). With 50 cards it's 51 queries, and every visitor runs them all.

The fix is to ask for the counts up front:

```php
$events = Event::with('club')
    ->withCount('attendees')
    ->orderBy('starts_at')
    ->paginate(9);
```

- `with('club')` (eager loading, from M2) loads all 9 clubs in **1** query.
- `withCount('attendees')` adds `attendees_count` to each event **inside the same query** as the events.

The page now takes 3 queries (the page count, the events with their counts, and the clubs) whether it shows 9 events or 900.

> **Show it live:** put `DB::enableQueryLog();` at the start of `index()` and `dd(DB::getQueryLog());` just before `return`. Try it with and without `with('club')`.

### 9. `resources/views/registrations/index.blade.php`: My events

```php
$events = $this->currentStudent()
    ->registeredEvents()
    ->with('club')
    ->orderBy('starts_at')
    ->get();
```

- `registeredEvents()` (with brackets) is a query, so we can add `with()` and `orderBy()` to it.
- `with('club')` again, because each row shows the club's name.
- Each row has a small **Cancel** form, which goes to the same `registrations.destroy` route; `back()` brings the user back here.

**New Bootstrap class:** `small` (smaller text).

## Common student mistakes

| Mistake | What they see |
|---|---|
| Pivot table named `events_users` or `user_event` | `SQLSTATE[42S02]: Base table or view not found: 1146 Table 'campus-event.event_user' doesn't exist` |
| `attach()` without checking for a duplicate first | `SQLSTATE[23000]: Integrity constraint violation: 1062 Duplicate entry '3-5' for key 'event_user.event_user_event_id_user_id_unique'` |
| A link instead of a form for Register | `The GET method is not supported for route events/3/registration. Supported methods: POST, DELETE.` |
| Forgot `@csrf` in the Register form | `419 Page Expired` |
| Forgot to run `migrate:fresh --seed`, so Sam doesn't exist | Every event page and "My events" shows `404 Not Found` (from `firstOrFail()`) |
| `{{ $event->attendees_count }}` without `withCount` / `loadCount` | No error, the number is just blank |
| `$event->attendees->count()` in the index loop | Works, but 1 extra query per card (N+1) |
| `hasMany` instead of `belongsToMany` | `SQLSTATE[42S22]: Column not found: 1054 Unknown column 'users.event_id'` |
| Left out `withTimestamps()` | No error, but `created_at` in `event_user` is always empty |

## Questions students might ask

1. **Why does the pivot table have its own `id`?**
   It isn't strictly needed, because the pair `event_id` + `user_id` is already unique. It's in our data model and is harmless; some tools and later features find a single id handy.

2. **What's the difference between `$event->attendees` and `$event->attendees()`?**
   Without brackets you get the loaded collection of users. With brackets you get a query you can keep building on: `->where(...)`, `->count()`, `->attach()`.

3. **If two students click Register for the last place at the same moment, can the event go over capacity?**
   In theory, yes: both could pass the `isFull()` check before either is saved. For a campus app it's very unlikely. Busy ticket sites prevent it with database transactions and row locks, a topic for later. Duplicates are always safe, because the unique constraint refuses them.

4. **Why `withCount` and not just `count()` in the view?**
   `withCount` asks the database for all the counts in one go. Calling `count()` per card asks the database once per card, which is the N+1 problem.

5. **Why is the "current student" in the base `Controller`?**
   So that M5 has exactly one place to change. After M5 we'll ask Laravel for the logged-in user instead, and this method goes away.

## Exercise

On the event page, under the registration button, list the **names of everyone registered**, in the order they registered (earliest first). Hint: the pivot's `created_at` is available on the relationship; look up `orderByPivot()` in the Laravel docs. Then show "Registered 2 days ago" next to each event on **My events**, using the pivot's `created_at` and `->diffForHumans()`. Make sure neither page adds one query per row.
