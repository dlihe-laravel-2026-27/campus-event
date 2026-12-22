# Extra: Rate limiting

**Rate limiting** caps how many times someone can do something in a set time. Past the limit, Laravel stops the request and answers **429 Too Many Requests** until the time is up.

M5 already limited the login form with `throttle:5,1`. This extra:

| Route | Limit | Counted per | Protects against |
|---|---|---|---|
| `POST /login` | 5 per minute | **email + IP address** | password guessing |
| `POST /register` | 30 per minute | IP address | scripts creating fake accounts |
| `/api/events`, `/api/events/{event}` | 60 per minute | IP address | scraping, overloading the server |

Login and register show a friendly message on the form instead of the bare "429" page.

## Concepts covered

- **The `throttle` middleware**: the short form `throttle:5,1` and **named limiters** (`throttle:login`).
- **`RateLimiter::for()`** and **`Limit::perMinute()`** in `AppServiceProvider`.
- **`by()`**: who shares a counter.
- **Shared IP addresses**: why a limit per IP alone can lock out a whole computer lab.
- **Custom responses** with `->response()`.
- **The `X-RateLimit-Limit`, `X-RateLimit-Remaining` and `Retry-After` headers.**
- **`$this->travel()`** in tests: moving the clock forward.

No new Bootstrap classes.

## Walkthrough (teaching order)

### 1. `app/Providers/AppServiceProvider.php`

`boot()` runs when the app starts, so it's where we set up the limiters, next to `Paginator::useBootstrapFive()`.

```php
RateLimiter::for('login', function (Request $request) {
    return Limit::perMinute(5)
        ->by(strtolower((string) $request->input('email')).'|'.$request->ip())
        ->response(function () {
            return back()
                ->withErrors(['email' => 'Too many login attempts. Please wait a minute and try again.'])
                ->onlyInput('email');
        });
});
```

- `RateLimiter::for('login', ...)` creates a limiter named `login`. The routes use it as `throttle:login`.
- `Limit::perMinute(5)`: 5 requests per minute. There are also `perSecond`, `perHour` and `perDay`.
- **`by(...)` is the key idea.** Every request with the same `by` value shares one counter. Here the value is the email and the IP address joined, for example `sam@example.com|192.168.1.20`.
- `strtolower(...)`: `Sam@Example.com` and `sam@example.com` count as the same account. Otherwise an attacker could get 5 more tries just by changing capital letters.
- **`response(...)`**: what to send when the limit is reached. By default it's a plain 429 error page. For a form, going back with an error message under the field is friendlier. We use `onlyInput('email')` so the password is never sent back to the page.

The `register` limiter works the same way, with `Limit::perMinute(30)->by($request->ip())`.

The `api` limiter has no `response()`, so API clients get the normal answer: status 429 with `{"message": "Too Many Attempts."}` as JSON.

### Why "email + IP", and not just IP?

For a guest, the short form `throttle:5,1` from M5 counts **per IP address**. On a campus network, many computers often reach the internet through **one shared public IP address**. Once the app is online, the whole computer lab would share those 5 attempts: 30 students logging in at the start of class, and from the 6th one onward everyone gets "Too Many Requests".

With **email + IP**:

- 5 wrong passwords for **one account** block that account (from that network) for a minute. That's what stops password guessing.
- A classmate logging in to **their own account** has a separate counter and isn't affected.

The same thinking sets the register limit to **30** per IP: a class can sign up together in the same minute, but a script making fake accounts is slowed to 30 a minute instead of thousands.

### 2. `routes/web.php`

```php
Route::post('/register', [RegisterController::class, 'store'])->middleware('throttle:register');
Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:login');
```

Only the **POST** routes are limited: showing the form is harmless, and sending it is what costs.

The `throttle` middleware runs **before** the controller and the Form Request. So every attempt counts, including ones with validation errors. That's on purpose: a script sending broken forms is still a script.

### 3. `routes/api.php`

```php
Route::apiResource('events', EventController::class)
    ->only(['index', 'show'])
    ->names('api.events')
    ->middleware('throttle:api');
```

Every API answer now carries headers that tell the client where it stands:

```
X-RateLimit-Limit: 60
X-RateLimit-Remaining: 59
```

Once the limit is reached, the 429 answer also says `Retry-After: 60`: how many seconds to wait. A well-written app reads these and slows down by itself.

### 4. `tests/Feature/RateLimitTest.php`

Five tests:

- **Login blocked after 5 attempts for the same email.** The 6th is refused **even with the right password**.
- **A classmate on the same network can still log in.** All test requests come from the same IP, like a computer lab, so this test proves the "email + IP" choice.
- **Registration blocked after 30 attempts**, and the 31st account isn't created.
- **The API allows 60 requests a minute**, the headers are right, and the 61st gets 429 with JSON.
- **The limits start again after a minute**: `$this->travel(61)->seconds()` moves the test's clock forward, so the test doesn't really wait.

## Common student mistakes

| Mistake | What happens |
|---|---|
| `throttle:login` in the route, but no `RateLimiter::for('login', ...)` | `Rate limiter [login] is not defined.` |
| `by($request->ip())` for login | Works on your laptop. Online, a whole computer lab shares 5 attempts. |
| `by($request->input('email'))` without the IP | One person can lock **anyone** out by typing their email wrong 5 times, from anywhere. Adding the IP limits that to their own network. |
| Throttling the GET routes (showing the form) | Students refreshing the page use up their attempts. |
| `->withInput()` in the custom response | The **password** is flashed back into the session. Use `onlyInput('email')`. |
| Testing the limit by hand and getting stuck | The counter lasts a minute. Wait, or run `php artisan cache:clear` (the counters live in the cache). |

## Questions students might ask

**1. Where are the counters stored?**
In the cache. Our `.env` uses the database cache store, so they're rows in the `cache` table. In tests, phpunit.xml uses the `array` store, so they start fresh for every test.

**2. Why does the 6th login fail even with the right password?**
The limiter doesn't know if a password is right, because it runs before the controller. That's the point: an attacker who finally guesses right on try 6 gets nothing until the minute is over.

**3. Isn't 30 registrations a minute a lot?**
It's a trade-off. Lower would block a real class signing up together, and higher would help fake-account scripts. You choose the number for your users. Real apps often add email verification or a CAPTCHA on top.

**4. Can logged-in users get a higher API limit?**
Yes: `by($request->user()?->id ?: $request->ip())`, and return a bigger `Limit` when there is a user. Our API has no logged-in users yet (M8).

**5. Does rate limiting stop a big attack (DDoS)?**
Not on its own. Laravel still has to start up for every request before it can refuse it. Large floods are stopped earlier, by the web server or a service in front of it. Rate limiting is for slowing down abuse of the app itself.

## Exercise

Limit **event registration** (`POST /events/{event}/registration`) to 10 per minute per logged-in user, so a script can't click Register on every event in a second.

1. Add `RateLimiter::for('event-registration', ...)` with `Limit::perMinute(10)->by($request->user()->id)`.
2. Add `->middleware('throttle:event-registration')` to the route.
3. Write a test: the 11th registration in a minute gets 429.
