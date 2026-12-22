# M9 Testing

**Day 10**

Until now we checked everything by clicking around in the browser. That works once, but after every change you'd have to click through the whole app again. **Feature tests** do the clicking for us: they send requests to the app and check the answers, in less than a second.

We test the rules that matter most:

1. A guest can see the events list.
2. A student can register once, and a second time fails.
3. A student cannot edit someone else's event (403).
4. Registration fails when the event is full.

```bash
php artisan test
```

```
  PASS  Tests\Feature\EventAuthorizationTest
  ✓ a student cannot edit someone else's event
  ✓ the organizer can edit their own event
  PASS  Tests\Feature\EventListTest
  ✓ a guest can see the events list
  ✓ the events list shows a message when there are no events
  PASS  Tests\Feature\RegistrationTest
  ✓ a student can register for an event
  ✓ a student cannot register for the same event twice
  ✓ a student cannot register when the event is full
  ...
  Tests:    9 passed
```

## Concepts covered

- **Feature tests vs unit tests**: a feature test sends a whole HTTP request through the app.
- **Pest**: `test('description', function () { ... })` and `expect()`.
- **Arrange, Act, Assert**: the three parts of every test.
- **The test database**: SQLite in memory (`phpunit.xml`), emptied before every test by **`RefreshDatabase`**.
- **Factories in tests**: `Event::factory()->create([...])` with just the values the test cares about.
- **`actingAs($user)`**: being logged in without the login form.
- **Response assertions**: `assertOk`, `assertSee`, `assertForbidden`, `assertRedirect`, `assertSessionHas`.
- **Database assertions**: `assertDatabaseHas`, `assertDatabaseMissing`, `fresh()`.
- **`Mail::fake()`**: catching emails instead of sending them.
- **Testing the test**: break the code on purpose and watch the test fail.

No new Bootstrap classes.

## Walkthrough (teaching order)

### 1. `phpunit.xml` (already there, no change)

The important lines:

```xml
<env name="DB_CONNECTION" value="sqlite"/>
<env name="DB_DATABASE" value=":memory:"/>
<env name="MAIL_MAILER" value="array"/>
<env name="QUEUE_CONNECTION" value="sync"/>
```

- Tests use an **SQLite database in memory**, not our MySQL database. It is created when the tests start and gone when they finish. **Running the tests never touches the real data.**
- `MAIL_MAILER=array`: emails are kept in memory, never sent.
- `QUEUE_CONNECTION=sync`: queued jobs run immediately, so no worker is needed.

These values override `.env` only while the tests run.

### 2. `tests/Pest.php`

```php
pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');
```

We removed the `//` in front of `->use(RefreshDatabase::class)`. Now every test in `tests/Feature`:

1. starts with **all tables created** from our migrations
2. starts with **empty tables**, so no test sees another test's data.

That's why each test makes the users and events it needs.

### 3. `tests/Feature/EventListTest.php`: a guest can see the events list

```php
test('a guest can see the events list', function () {
    // Arrange
    $events = Event::factory()->count(3)->create();

    // Act
    $response = $this->get('/events');

    // Assert
    $response->assertOk();
    foreach ($events as $event) {
        $response->assertSee($event->title);
        $response->assertSee($event->club->name);
    }
});
```

Every test has three parts. Write them out as comments the first few times:

- **Arrange**: build the situation. `Event::factory()` (from M2) also makes a club and an organizer for each event.
- **Act**: do one thing. `$this->get('/events')` is a browser visit, **without logging in**, so we are a guest.
- **Assert**: check the result. `assertOk()` means status 200. `assertSee()` searches the page's HTML for the text.

The second test checks the `@forelse` empty state from M1.

### 4. `tests/Feature/RegistrationTest.php`: register once, then fail

```php
test('a student cannot register for the same event twice', function () {
    $student = User::factory()->create();
    $event = Event::factory()->create(['capacity' => 10]);

    $this->actingAs($student)->post("/events/{$event->id}/registration");

    $response = $this->actingAs($student)->post("/events/{$event->id}/registration");

    $response->assertSessionHas('error', 'You are already registered for this event.');
    expect($event->attendees()->count())->toBe(1);
});
```

- `User::factory()->create()` makes a **student**, because `role` defaults to `student` (M5).
- **`actingAs($student)`** logs the student in for the request: no login form, no password.
- `post(...)` sends the Register button's form. Tests don't need `@csrf`, because Laravel switches the CSRF check off while testing.
- `assertSessionHas('error', '...')` checks the **flash message** the controller set with `->with('error', ...)`.
- We pass `'capacity' => 10` on purpose. The factory sometimes makes events with no limit and sometimes with a limit. Setting it ourselves means the test never depends on luck.

The other two tests in the file:

- **A student can register**: `assertDatabaseHas('event_user', [...])` looks for that exact row in the pivot table. `Mail::fake()` plus `Mail::assertQueued(RegistrationConfirmed::class)` checks the M7 email without sending anything.
- **Registration fails when the event is full**: a capacity of 2, `attach()` two other students, then try. `assertDatabaseMissing` proves no row was added.

### 5. `tests/Feature/EventAuthorizationTest.php`: 403 for someone else's event

```php
test('a student cannot edit someone else\'s event', function () {
    $organizer = User::factory()->create(['role' => 'organizer']);
    $event = Event::factory()->create(['user_id' => $organizer->id, 'title' => 'Original title']);
    $student = User::factory()->create();

    $this->actingAs($student)->get("/events/{$event->id}/edit")->assertForbidden();

    $this->actingAs($student)->put("/events/{$event->id}", [/* valid data */])->assertForbidden();

    expect($event->fresh()->title)->toBe('Original title');
});
```

- We test **both doors**: the edit page (`Gate::authorize` in the controller) and the form submission (`authorize()` in `EventRequest`). In M6 we said hiding the button isn't enough. This test proves the server says no.
- The `put` sends **valid** data, so the only possible reason for a 403 is the permission rule, not a validation error.
- `$event->fresh()` reloads the event from the database. `$event` itself is the old copy in memory and would always say "Original title".

**The second test, "the organizer can edit their own event", is a control.** The first test would also pass if the edit page were broken for *everyone*. Checking that the right person still gets in proves the 403 comes from the rule.

### 6. Testing the tests

A test that never fails is worthless. Show the class:

1. In `RegistrationController::store()`, change `if ($event->isFull())` to `if (false)`.
2. Run `php artisan test`: **"a student cannot register when the event is full" fails.**
3. Undo the change: all green again.

We did this for every rule while writing these tests. Each break made exactly one test fail:

| What we broke | Test that failed |
|---|---|
| Removed the "already registered" check | a student cannot register for the same event twice |
| Removed the `isFull()` check | a student cannot register when the event is full |
| Removed `Gate::authorize('update', $event)` from `edit()` | a student cannot edit someone else's event |
| Made `EventRequest::authorize()` return `true` | a student cannot edit someone else's event |

Interesting detail for the first row: without the check, the second registration crashes with `UNIQUE constraint failed: event_user.event_id, event_user.user_id`. That's the unique index from the M4 migration, our safety net in the database. The user would see an error page instead of a friendly message, so the check in the controller is still needed.

### Useful commands

```bash
php artisan test                               # every test
php artisan test --filter=RegistrationTest     # one file
php artisan test --filter="full"               # tests whose name contains "full"
```

The two `ExampleTest.php` files that came with Laravel are still there and still pass (the home page loads; true is true). Delete them if you prefer.

## Common student mistakes

| Mistake | What happens |
|---|---|
| Forgot `->use(RefreshDatabase::class)` (left the `//`) | `Expected response status code [200] but received 500.` followed by `SQLSTATE[HY000]: General error: 1 no such table: events`. The in-memory database has no tables. |
| Checking `$event->title` instead of `$event->fresh()->title` after an update | The test passes even when the update worked, because `$event` is the old copy in memory. |
| Testing only that the student gets 403 | Passes even if the edit page is broken for everyone. Add the organizer control test. |
| Relying on the factory's random capacity | The test passes most of the time and fails now and then, when the factory picked "no limit". Always set the values the test depends on. |
| Two `actingAs()` users in one test, but forgetting the second `actingAs()` | The second request is still made as the first user, so the result makes no sense. |
| Asserting an exact message, then changing the message in the controller | `Failed asserting that null matches expected 'You are already registered for this event.'.` (or the old text). The test and the code must agree. |
| Running the tests and worrying about the real data | Nothing to worry about: `phpunit.xml` points the tests at SQLite in memory. If a student's `phpunit.xml` lost those lines, the tests **would** use MySQL and `RefreshDatabase` would empty it. Check `phpunit.xml` first. |

## Questions students might ask

**1. Why SQLite in tests when the app uses MySQL?**
It's fast and needs no setup: the database lives in memory and disappears afterwards. For a small app like ours it behaves the same. Large apps sometimes test on MySQL too, to catch differences between the two.

**2. Why make new users in every test instead of using the seeded ones?**
`RefreshDatabase` empties the tables, so the seeded users aren't there. And that's good: a test that builds its own data shows exactly what situation it checks, and can't break because someone changed the seeder.

**3. What is the difference between `assertSee` and `assertSessionHas`?**
`assertSee` reads the HTML of the page that came back. After a POST the app *redirects*, so there is no page yet, only a flash message in the session. `assertSessionHas` reads that.

**4. Does `Mail::fake()` mean the email code is not tested?**
It tests that the right email was queued for the right action. It doesn't test the email's HTML. A Mailable can be tested on its own with `(new RegistrationConfirmed($user, $event))->assertSeeInHtml('...')`.

**5. How many tests is enough?**
Test the rules that would hurt if they broke silently: who may do what, limits like capacity, and money if there is any. You don't need a test for every page title.

## Exercise

Write a test: **an organizer cannot delete another organizer's event.**

- Make two organizers and one event belonging to the first.
- Send `delete("/events/{$event->id}")` as the second organizer.
- Assert 403, and that the event still exists (`assertDatabaseHas('events', ['id' => $event->id])`).

Then break it on purpose: remove `Gate::authorize('delete', $event)` from `EventController::destroy()`, and check that your test fails. Put the line back.
