# Extra: The `upcoming()` query scope

The events page says "Upcoming events", but until now it also listed events that were already over. Now the website list and `GET /api/events` show only events that haven't started yet.

The rule "not started yet" lives in **one place**, a query scope on the Event model, and both lists use it.

## Concepts covered

- **Local query scopes**: giving a piece of a query a name.
- The **`#[Scope]` attribute**, and the older `scopeUpcoming()` style.
- **Chaining** a scope with `with()`, `when()`, `orderBy()`...
- **Tests and time**: why tests shouldn't use fixed dates.

No new Bootstrap classes.

## Walkthrough (teaching order)

### 1. `app/Models/Event.php`

```php
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;

#[Scope]
protected function upcoming(Builder $query): void
{
    $query->where('starts_at', '>=', now());
}
```

- `#[Scope]` tells Laravel "this method is a scope". Now we can write **`Event::upcoming()`**, and it adds the `where` to the query.
- `$query` is the query being built. The scope adds to it and returns nothing.
- `now()` is the current date and time, worked out each time the query runs.
- The method is `protected`, because nobody calls it directly. They call `Event::upcoming()`, and Laravel calls the method for them.

**Older style**: you'll see this in many tutorials, and it still works in Laravel 13:

```php
public function scopeUpcoming(Builder $query): void
{
    $query->where('starts_at', '>=', now());
}
```

The `scope` prefix is dropped when you use it: `Event::upcoming()`. Both styles do the same thing. Don't mix them on one method.

### 2. The two controllers

`EventController::index()`:

```php
$events = Event::upcoming()
    ->with('club')
    ->withCount('attendees')
    ->when(...)   // the club and date filters
    ->orderBy('starts_at')
    ->paginate(9)
    ->withQueryString();
```

`Api\EventController::index()` starts with `Event::upcoming()` too.

A scope chains like any other query method. It goes first here so the line reads like a sentence: "upcoming events, with their club, with a count of attendees...".

What still shows past events, on purpose:

- **An event's own page** (`/events/5`): an old link should still work.
- **My events**: your history includes events you went to.
- **A club's page**: it lists all of that club's events. (See the exercise.)

### 3. `tests/Feature/EventListTest.php`

```php
test('past events are not shown', function () {
    Event::factory()->create(['title' => 'Last week\'s talk', 'starts_at' => now()->subWeek()]);
    Event::factory()->create(['title' => 'Next week\'s talk', 'starts_at' => now()->addWeek()]);

    $this->get('/events')
        ->assertSee('Next week&#039;s talk', false)
        ->assertDontSee('Last week&#039;s talk', false);

    $this->getJson('/api/events')->assertJsonCount(1, 'data');
});
```

Why `&#039;`? `{{ }}` escapes the apostrophe in the HTML. The `false` tells `assertSee` to search for exactly that text, without escaping it a second time.

### 4. `tests/Feature/EventFilterTest.php`: no fixed dates

The filter tests used dates like `'2027-03-10 09:00'`. That works today. But after 10 March 2027 those events are in the past, the list hides them, and the tests fail although nothing in the code changed. Every date is now counted from today:

```php
$day = now()->addMonth()->format('Y-m-d');
Event::factory()->create(['title' => 'Morning talk', 'starts_at' => "$day 09:00"]);
```

The rule: **in tests, build dates from `now()`**, unless the test is about one particular date.

## Common student mistakes

| Mistake | What happens |
|---|---|
| Writing `->where('starts_at', '>=', now())` in each controller instead of a scope | Works, until the rule changes (say, "include events that started less than an hour ago") and one place is forgotten. |
| Forgot `#[Scope]` (or the `scope` prefix) | `Too few arguments to function App\Models\Event::upcoming(), 0 passed ... and exactly 1 expected`: PHP calls the method directly, without a query. |
| Using the older style but calling `Event::scopeUpcoming()` | `Call to undefined method App\Models\Event::scopeUpcoming()` (or a similar error). Drop the `scope` when calling. |
| `return $query->where(...)` with a `: void` return type | `A void function must not return a value`. Either remove `return`, or remove `: void`. |
| `where('starts_at', '>', today())` | Hides every event from earlier **today**, even those still to come this evening: `today()` is midnight. |
| Fixed dates in tests, like `'2027-03-10'` | Tests start failing on their own once that date has passed. |

## Questions students might ask

**1. What is the difference between a scope and a relationship?**
A relationship links two models (`$event->club`). A scope filters one model's query (`Event::upcoming()`).

**2. Can a scope take a value?**
Yes: `protected function forClub(Builder $query, int $clubId): void`, used as `Event::forClub(3)`. Our club filter could become that.

**3. Could I make every Event query upcoming automatically?**
Yes, with a *global* scope. But then the event page, My events and the admin views would all need to switch it off again. A local scope, used where you want it, is clearer.

**4. Why is `now()` safe here? It changes every second.**
It's worked out when the query runs, so every page load uses the current time. That's exactly what "upcoming" means.

**5. Can I register for a past event through its page?**
Yes, the Register button is still there. A good fix: one more check in `RegisterForEvent`, "This event has already started." See the exercise.

## Exercise

1. On a club's page (`ClubController::show()`), list only that club's upcoming events. (Hint: scopes work on relationships too: `$club->events()->upcoming()`.)
2. In `RegisterForEvent`, refuse past events with `RegistrationException('This event has already started.')`, and add a test for it.
