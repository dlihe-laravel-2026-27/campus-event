# M8 API

**Day 9**

The website returns HTML for people. An **API** returns **JSON** for programs: a mobile app, another website, a script. We add two read-only endpoints:

- `GET /api/events`: the events list, 10 per page
- `GET /api/events/{event}`: one event

Each event includes its club's name, and internal fields (ids of other tables, file paths, timestamps) are hidden.

```json
{
    "data": {
        "id": 1,
        "title": "Robot building night",
        "description": "Bring your laptop...",
        "venue": "Room 101",
        "starts_at": "2027-02-09T10:00:00+00:00",
        "capacity": 30,
        "registered": 2,
        "club": "Robotics Club",
        "poster_url": "http://localhost:8000/storage/posters/kX9a....jpg"
    }
}
```

## Concepts covered

- **What an API is**, and JSON vs HTML.
- **`routes/api.php`**: the `/api` prefix and the `api` middleware group (no sessions, no CSRF).
- **`Route::apiResource()`**, and **route names** that must not clash with the website's.
- **API Resources** (`JsonResource`): choosing exactly which fields go out.
- **`EventResource::collection()`** with pagination: `data`, `links` and `meta`.
- **`whenCounted()`**: a field that appears only when it was loaded.
- **JSON errors**: a 404 as JSON, not an HTML page.

No new Bootstrap classes: there is no HTML in this milestone.

## Walkthrough (teaching order)

### 1. `bootstrap/app.php`

```php
->withRouting(
    web: __DIR__.'/../routes/web.php',
    api: __DIR__.'/../routes/api.php',
    commands: __DIR__.'/../routes/console.php',
    health: '/up',
)
```

A new Laravel 13 app has no API routes file. The official command `php artisan install:api` would add this line and the file, but it also installs the **Sanctum** package and a migration for API tokens. We don't need tokens (our endpoints are public), so we add the one line by hand.

Routes in `routes/api.php` automatically:

- start with **`/api`**
- use the **`api` middleware group**: no session, no cookies and no CSRF token. An API client is a program, not a browser with a login form.

This file already had this, from the start:

```php
$exceptions->shouldRenderJsonWhen(
    fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
);
```

It means any error under `/api/...` is sent as JSON, even when the client didn't ask for JSON.

### 2. `routes/api.php`

```php
Route::apiResource('events', EventController::class)
    ->only(['index', 'show'])
    ->names('api.events');
```

- `apiResource` is `resource` without `create` and `edit`, the two routes that only show HTML forms. An API has no forms.
- `only(['index', 'show'])`: read-only for now.
- **`names('api.events')`** is the important line. `resource` names its routes `events.index` and `events.show`, and the website already uses those names. Without `names()`, the API's routes **replace** the website's in `route()`: the navbar's Events link would open `/api/events` and show JSON. With it, the names are `api.events.index` and `api.events.show`.

Check with `php artisan route:list --path=api`.

### 3. `app/Http/Resources/EventResource.php`

Made with `php artisan make:resource EventResource`.

```php
public function toArray(Request $request): array
{
    return [
        'id' => $this->id,
        'title' => $this->title,
        'description' => $this->description,
        'venue' => $this->venue,
        'starts_at' => $this->starts_at->toIso8601String(),
        'capacity' => $this->capacity,
        'registered' => $this->whenCounted('attendees'),
        'club' => $this->club->name,
        'poster_url' => $this->poster_path ? Storage::disk('public')->url($this->poster_path) : null,
    ];
}
```

- **Why not just `return $event;`?** Laravel would turn the whole model into JSON: `user_id`, `club_id`, `poster_path`, `created_at` and `updated_at`, and any column we add in the future. A Resource is a **list of what is allowed out**: a new column stays private until we add it here. It's the same idea as `$fillable`, but for output.
- Inside the Resource, `$this->title` is the event's title.
- `club` is the club's **name**, not `club_id`. An app showing the list doesn't want to make a second request to find out what club 3 is.
- `toIso8601String()` gives a standard date format that every programming language can read.
- `whenCounted('attendees')` includes `registered` only when the controller used `withCount('attendees')`. Otherwise the key is left out, instead of running a count query for each event.
- `poster_url` is a **full URL** the app can open. `poster_path` is our private detail of where the file sits on our disk.

### 4. `app/Http/Controllers/Api/EventController.php`

Made with `php artisan make:controller Api/EventController`. The `Api/` folder keeps it apart from the website's `EventController`: same model, different output.

```php
public function index(): AnonymousResourceCollection
{
    $events = Event::with('club')
        ->withCount('attendees')
        ->orderBy('starts_at')
        ->paginate(10);

    return EventResource::collection($events);
}

public function show(Event $event): EventResource
{
    $event->load('club')->loadCount('attendees');

    return new EventResource($event);
}
```

- **`with('club')` matters even more here.** The Resource reads `$this->club->name` for every event. Without `with('club')`, 10 events would take 10 extra queries (the N+1 problem from M4). With it, the list takes 3 queries in total (count for pagination, events, clubs), however many events there are.
- `EventResource::collection($events)` runs the Resource on every event. Because `$events` is paginated, Laravel adds:
  - `links`: `first`, `last`, `prev` and `next` page URLs
  - `meta`: `current_page`, `last_page`, `per_page`, `total`, ...
- Page 2 is `/api/events?page=2`.
- `new EventResource($event)` wraps one event in `{"data": {...}}`.
- Route model binding works as on the website. An unknown id gives **404 as JSON**:

  ```json
  { "message": "No query results for model [App\\Models\\Event] 99999" }
  ```

  With `APP_DEBUG=true` (our local `.env`), you also see `exception`, `file` and a long `trace`. On a live server `APP_DEBUG` must be `false`, so that internal detail is never shown.

## Common student mistakes

| Mistake | What happens |
|---|---|
| Created `routes/api.php` but forgot the `api:` line in `bootstrap/app.php` | 404 as JSON: `"message": "The route api/events could not be found."` Laravel never reads the file. |
| No `->names('api.events')` | No error, but every `route('events.index')` on the website now points to `/api/events`, so the navbar's Events link shows JSON. And `php artisan route:cache` fails with: `Unable to prepare route [events] for serialization. Another route has already been assigned name [events.index].` |
| `return $event;` or `return Event::paginate(10);` without a Resource | Works, but sends every column: `user_id`, `club_id`, `poster_path`, `created_at` and `updated_at`. On the `users` table this is how emails leak. |
| Forgot `with('club')` | No error, and the JSON looks the same. But each event runs one more query: 11 queries for 10 events instead of 3. |
| `'registered' => $this->whenCounted('attendees')` without `withCount` in the controller | No error: the `registered` key is simply missing from the JSON. |
| Writing `'poster_url' => $this->poster_path` | The app gets `posters/abc.jpg`, which it can't open. Send a full URL. |
| Forgot `use App\Http\Controllers\Controller;` in `Api/EventController.php` | `Class "App\Http\Controllers\Api\Controller" not found`: the controller is in the `Api` folder now, so PHP looks for `Controller` there. |
| `Event::all()` instead of `paginate()` | Works today, but with 5,000 events every request sends all 5,000. |

## Questions students might ask

**1. How do I look at the API without writing an app?**
Open `http://localhost:8000/api/events` in the browser. Firefox shows JSON nicely, and Chrome shows it nicely with its "Pretty-print" checkbox. You can also use the terminal: `curl http://localhost:8000/api/events`. Or use a tool such as Postman, Insomnia, or the HTTP client built into PhpStorm and VS Code.

**2. Why is everything inside `"data"`?**
It leaves room for other keys next to it, such as `links` and `meta` for pagination. The single-event response uses `data` too, so apps always find the event in the same place.

**3. Why not reuse the website's EventController and check "is this an API request?"**
One controller with two kinds of output soon becomes full of `if`s. Two small controllers are easier to read, and they share the same model and the same query style.

**4. Could the API also create events?**
Yes, with `store`, `update` and `destroy`. But then the API needs to know *who* is calling. The `api` group has no sessions, so it would use tokens, which is what Sanctum (`php artisan install:api`) is for. That's a later topic. Our two endpoints only show public information, which guests can see on the website anyway.

**5. Is the API protected against someone requesting it thousands of times?**
Not yet. We could add `->middleware('throttle:60,1')` (60 requests a minute), as we did for login in M5.

## Exercise

Add the organizer's **name** to the JSON as `"organizer": "Olivia Organizer"`, but **not** their email or id.

Then check how many queries the list takes. If it went up by 10, what do you add in the controller? (Hint: `with()` takes several relationships.)
