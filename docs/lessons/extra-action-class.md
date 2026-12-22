# Extra: An Action class

**An Action class does one job.** Ours, `RegisterForEvent`, registers a user for an event, with every rule that belongs to it. The controller keeps only the web part: who is logged in, where to redirect, which message to show.

Action classes are not a Laravel feature. There's no `make:action` command and no `app/Actions` folder in a new app. They are a widely used way to organise code once an app grows. Nothing changes for the user: the same buttons and the same messages. That's why the M9 tests didn't change at all, and they still pass.

## Concepts covered

- **Single responsibility**: one class, one job, one public method (`handle`).
- **Moving code out of a controller** without changing what the app does (a *refactor*).
- **Custom exceptions** to say "no" from deep inside the code.
- **`try` / `catch`** in the controller.
- **Dependency injection**: Laravel creates the Action for us when it's a controller parameter.
- **Database transactions and `lockForUpdate()`**: stopping two people taking the last place.
- **Testing a class directly**, without HTTP.

No new Bootstrap classes.

## Before and after

**Before**, `RegistrationController::store()` did everything:

```php
public function store(Event $event): RedirectResponse
{
    if ($event->attendees()->where('user_id', Auth::id())->exists()) {
        return back()->with('error', 'You are already registered for this event.');
    }
    if ($event->isFull()) {
        return back()->with('error', 'Sorry, this event is full.');
    }
    $event->attendees()->attach(Auth::id());
    Mail::to(Auth::user())->send(new RegistrationConfirmed(Auth::user(), $event));

    return back()->with('success', 'You are registered. A confirmation email is on its way.');
}
```

**After**, the rules live in the Action, and the controller asks it to do the job:

```php
public function store(Event $event, RegisterForEvent $registerForEvent): RedirectResponse
{
    try {
        $registerForEvent->handle(Auth::user(), $event);
    } catch (RegistrationException $e) {
        return back()->with('error', $e->getMessage());
    }

    return back()->with('success', 'You are registered. A confirmation email is on its way.');
}
```

## Walkthrough (teaching order)

### 1. `app/Exceptions/RegistrationException.php`

Made with `php artisan make:exception RegistrationException`. It is empty: a name is all it needs.

Why an exception? The Action doesn't know about web pages, so it can't `return back()`. It needs a way to say "no, and here's why". Throwing an exception stops the Action at once and carries the message out to whoever called it.

### 2. `app/Actions/RegisterForEvent.php`

Made with `php artisan make:class Actions/RegisterForEvent`, which creates the `app/Actions` folder.

```php
public function handle(User $user, Event $event): void
{
    DB::transaction(function () use ($user, $event) {
        $event = Event::whereKey($event->id)->lockForUpdate()->firstOrFail();

        if ($event->attendees()->where('user_id', $user->id)->exists()) {
            throw new RegistrationException('You are already registered for this event.');
        }

        if ($event->isFull()) {
            throw new RegistrationException('Sorry, this event is full.');
        }

        $event->attendees()->attach($user->id);
    });

    Mail::to($user)->send(new RegistrationConfirmed($user, $event));
}
```

Points to make:

- **It takes `User $user`, not `Auth::user()`.** The Action doesn't care who is logged in. An admin page could call it with any student. That's what makes it reusable.
- **One public method, `handle()`**, so it's always clear how to use it.
- **The transaction and the lock fix a real bug** that the old controller had:
  - Event with 30 places, 29 taken. Two students click Register at the same moment.
  - Without a lock, both requests count 29, both see "not full", and both are added: **31 / 30**.
  - `lockForUpdate()` locks that event's row until the transaction ends. The second request waits, then counts 30, and gets "Sorry, this event is full."
  - `DB::transaction()` is what decides when the lock ends. If an exception is thrown inside it, any changes made inside are undone and the exception continues out.
- **The email is sent after the transaction**, so it only goes out once the registration is really saved.

### 3. `app/Http/Controllers/RegistrationController.php`

- **`RegisterForEvent $registerForEvent` as a parameter**: Laravel sees the class name and creates the object for us. This is called *dependency injection*. It's the same thing Laravel already does for `Event $event` and for Form Requests.
- `try { ... } catch (RegistrationException $e) { ... }`: if the Action throws, we catch it and show its message as the `error` flash. Any other kind of exception (a real crash) is *not* caught, and shows an error page, which is what we want.
- The `Mail` and `RegistrationConfirmed` imports moved to the Action, along with the code.

### 4. `tests/Feature/RegisterForEventTest.php`

```php
test('it refuses a second registration', function () {
    // ...arrange: the user is already attached...
    app(RegisterForEvent::class)->handle($user, $event);
})->throws(RegistrationException::class, 'You are already registered for this event.');
```

- `app(RegisterForEvent::class)` asks Laravel for the object, just as the controller gets it.
- No `$this->post()`, no `actingAs()`: we test the rules directly.
- **`->throws(...)`** on the test: the test passes only if that exception, with that message, is thrown.
- `expect(fn () => ...)->toThrow(...)` does the same thing inside the test, so we can check more afterwards. The "full" test uses it to confirm that nothing was added and no email was queued.

**The old `RegistrationTest` is unchanged and still passes.** That is how you refactor safely: tests from the outside first, then change the inside, then run them again.

One honest limit: our tests run on SQLite, which ignores `lockForUpdate()`, and they run one request at a time. They prove the rules, not the lock. MySQL does honour the lock.

## Common student mistakes

| Mistake | What happens |
|---|---|
| Using `Auth::user()` inside the Action | Works from the website, but the Action can't be used for anyone except the logged-in user, and its tests need `actingAs()`. Pass the user in. |
| `return back()->with(...)` inside the Action | The Action now depends on the web, and its return value is ignored by the controller. Throw an exception instead. |
| Catching `Exception` instead of `RegistrationException` | Real errors, like a lost database connection, are shown as a friendly "error" message and hidden from you. |
| Forgot `use App\Exceptions\RegistrationException;` in the controller | The `catch` silently never matches (PHP looks for `App\Http\Controllers\RegistrationException`), so "event full" becomes an error page. |
| `lockForUpdate()` without `DB::transaction()` | No error, but the lock ends straight after the query, so two requests can still overbook. |
| Sending the email inside the transaction | If the transaction is undone after the email was queued, the user gets a confirmation for a registration that doesn't exist. |
| `new RegisterForEvent()` in the controller instead of a parameter | Works here, but Laravel can't swap it in tests, or pass it things it needs later. Let Laravel create it. |

## Questions students might ask

**1. When should I make an Action class?**
When the same job is needed in more than one place (the website, the API, an admin page, an artisan command), or when a controller method gets long with rules. For a one-line `update()`, it's not worth it.

**2. Isn't this just a service class?**
Close. A "service" usually groups many methods about one topic (`EventService` with register, cancel, export...). An Action is one job only. Smaller classes are easier to name, find and test.

**3. Why didn't we make an Action for cancelling?**
Cancelling is one line (`detach`) with no rules. When it grows, for example "you can't cancel less than an hour before the start", it becomes a good second Action.

**4. Why is the exception empty? Doesn't it need code?**
It inherits everything (the message, `getMessage()`) from PHP's `Exception`. Its only job is its *name*, so the controller can catch exactly this kind of problem.

**5. Could the API register users now?**
Yes: an API controller method would call the same `$registerForEvent->handle($user, $event)` and return JSON instead of redirecting. The rules come along for free. (It would need API login first, as M8's notes said.)

## Exercise

Make a second Action, **`CancelRegistration`**, with one rule: you can't cancel an event that has already started.

- `handle(User $user, Event $event)` throws a `RegistrationException("This event has already started.")` when `$event->starts_at->isPast()`, and otherwise calls `detach`.
- Use it in `RegistrationController::destroy()`, the same way as `store()`.
- Write two tests that call the Action directly. (Hint: `Event::factory()->create(['starts_at' => now()->subHour()])`.)
