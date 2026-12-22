# Extra: Filter events by club and date

Above the events list there is now a small form: choose a club, a date, or both, and press **Filter**. The choices go into the URL, for example `/events?club=2&date=2027-03-10`. That means a filtered list can be bookmarked or shared, and page 2 stays filtered.

## Concepts covered

- **GET forms**: the values go into the URL's query string, and no `@csrf` is needed.
- **`request('club')`** in Blade: reading a value from the URL, to keep the form filled in.
- **Validating a GET request** with a Form Request, and **`$redirectRoute`**.
- **Conditional queries with `when()`**.
- **`whereDate()`**: comparing only the day of a datetime column.
- **`withQueryString()`**: pagination links that keep the filter.

**New Bootstrap classes:** `g-2` (a small gap between the columns of a row), `align-items-end` (lines the columns up along their bottom edge, so the button sits level with the fields, not with their labels), `col-auto` (a column only as wide as what's inside it), `col-md-3` (a quarter of the width on medium screens and up).

## Walkthrough (teaching order)

### 1. `app/Http/Requests/EventFilterRequest.php`

```php
protected $redirectRoute = 'events.index';

public function authorize(): bool
{
    return true; // guests may filter too
}

public function rules(): array
{
    return [
        'club' => ['nullable', 'integer', 'exists:clubs,id'],
        'date' => ['nullable', 'date'],
    ];
}
```

- Why validate at all? Anyone can type `/events?date=hello` into the address bar. We check URL values like any other form.
- **`$redirectRoute` is the important line.** When validation fails, Laravel normally goes "back" to the previous page. On a GET page, the previous page can be **this same bad URL**: the browser is sent to it, it fails again, it's sent back again... and stops with **"too many redirects"**. We found exactly this while building the feature. `$redirectRoute` always sends a bad filter to the plain events list, where the error is shown under the field.

### 2. `app/Http/Controllers/EventController.php`: `index()`

```php
public function index(EventFilterRequest $request): View
{
    $events = Event::with('club')
        ->withCount('attendees')
        ->when($request->filled('club'), function ($query) use ($request) {
            $query->where('club_id', $request->input('club'));
        })
        ->when($request->filled('date'), function ($query) use ($request) {
            $query->whereDate('starts_at', $request->input('date'));
        })
        ->orderBy('starts_at')
        ->paginate(9)
        ->withQueryString();

    return view('events.index', [
        'events' => $events,
        'clubs' => Club::orderBy('name')->get(),
    ]);
}
```

- **`when(condition, function)`** adds the `where` only if the condition is true. Without it you'd write `$query = Event::...; if (...) { $query->where(...); }`, which does the same thing in more lines.
- `$request->filled('club')` is true only when `club` is in the URL **and not empty**. Choosing "All clubs" sends `club=` (empty), so no filter is added.
- `use ($request)` lets the function see `$request` from outside it. PHP functions don't see outside variables unless you say so.
- **`whereDate`** compares only the date part. `starts_at` holds `2027-03-10 18:30:00`, so `where('starts_at', '2027-03-10')` would match nothing. `whereDate` matches every event on that day.
- **`withQueryString()`** puts `club=...&date=...` into the pagination links. Without it, clicking "2" shows page 2 of **all** events.
- `clubs` is passed for the dropdown. The page still takes 3 queries for the events (with clubs and counts), plus one for the dropdown.

### 3. `resources/views/events/index.blade.php`

```blade
<form action="{{ route('events.index') }}" method="GET" class="row g-2 align-items-end mb-4">
    <div class="col-md-4">
        <label for="club" class="form-label">Club</label>
        <select id="club" name="club" class="form-select @error('club') is-invalid @enderror">
            <option value="">All clubs</option>
            @foreach ($clubs as $club)
                <option value="{{ $club->id }}" @selected(request('club') == $club->id)>{{ $club->name }}</option>
            @endforeach
        </select>
        ...
    </div>

    <div class="col-md-3">
        <label for="date" class="form-label">Date</label>
        <input type="date" id="date" name="date" value="{{ request('date') }}" class="form-control ...">
    </div>

    <div class="col-auto">
        <button type="submit" class="btn btn-primary">Filter</button>
        @if (request()->filled('club') || request()->filled('date'))
            <a href="{{ route('events.index') }}" class="btn btn-outline-secondary">Clear</a>
        @endif
    </div>
</form>
```

- **`method="GET"`, no `@csrf`.** CSRF protects requests that *change* data (POST, PUT, DELETE). A GET only reads.
- **`request('club')`, not `old('club')`.** `old()` is for a form that came back after a failed POST. Here the values are simply in the URL, and `request()` reads them.
- We didn't use `<x-input>` for the date: it wraps itself in `mb-3` and uses `old()`, which suit the create and edit forms, not this one-line filter bar.
- **Clear** is just a link to `/events` with no query string.
- The empty state now has two messages: "No events match these filters." when filtering, and the old "no upcoming events yet" when there are none at all.

### 4. `tests/Feature/EventFilterTest.php`

Six tests:

- filter by club
- filter by date (two events on the same day at different times both match)
- both filters together
- the "no match" message
- page links keep the filter
- a wrong value goes to the plain list, twice in a row, to prove there's no redirect loop

## Common student mistakes

| Mistake | What happens |
|---|---|
| `$request->validate()` in the controller instead of a Form Request with `$redirectRoute` | Works with the form, but typing a bad value twice gives the browser error **"too many redirects"** (`ERR_TOO_MANY_REDIRECTS`). |
| `where('starts_at', $date)` instead of `whereDate` | No error, and never any results: no event starts at exactly midnight. |
| Forgot `withQueryString()` | Page 1 is filtered, but page 2 shows all events. |
| Forgot `use ($request)` in the `when()` function | `Undefined variable $request` |
| `if ($request->has('club'))` instead of `filled` | "All clubs" sends `club=` (empty but present), so the query becomes `where club_id = null` and shows nothing. |
| `method="POST"` on the filter form | `419 Page Expired` without `@csrf`. With it, the form hits `POST /events`, the **create event** route: guests are sent to the login page, students get 403, and organizers get "The title field is required." And the URL can't be bookmarked. |
| `old('date')` to refill the date field | The field is always empty after filtering: `old()` only has values after a failed POST. |

## Questions students might ask

**1. Why does the URL change when I filter?**
GET forms put their fields in the URL. That's on purpose: you can bookmark the result, share it, or press Back.

**2. Why validate a filter? The worst case is no results.**
A wrong value such as `date=hello` would otherwise reach the database. Some databases give an error page, others quietly return nothing. Validating gives the same clear message everywhere.

**3. Why the club id in the URL and not its slug?**
It keeps the query simple: `where('club_id', ...)`. With the slug you'd need `whereHas('club', ...)`. Both are fine.

**4. Does the API filter too?**
Not yet. `Api\EventController::index()` could use the same `when()` lines and the same Form Request. (That redirect wouldn't matter there: errors under `/api` are sent as JSON, not redirected.)

## Exercise

Replace the single date with a **date range**: "From" and "To".

- Rules: `from` and `to` are both `nullable` and `date`, and `to` must be `after_or_equal:from`.
- Query: `whereDate('starts_at', '>=', ...)` and `whereDate('starts_at', '<=', ...)`, each inside its own `when()`.
- Add a test: an event on the last day of the range is included.
