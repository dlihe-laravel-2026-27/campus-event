# M3 CRUD and validation

- **Day 4 (tag `day-04`):** create, show, edit and delete events, with validation and flash messages.
- **Day 5 (tag `day-05`):** clubs CRUD, the students' mini-project. *(Built later.)*

"CRUD" means **C**reate, **R**ead, **U**pdate, **D**elete: the four things almost every web app does with its data.

---

## Day 4: events CRUD

### Concepts covered

- **Resource routes**: one line, `Route::resource('events', ...)`, gives the 7 standard routes.
- **Route model binding**: `show(Event $event)` receives the event whose id is in the URL, or a 404 page.
- **Forms that change data**: `method="POST"`, `@csrf`, and `@method('PUT')` / `@method('DELETE')`.
- **Validation**: first with `$request->validate()` in the controller, then moved to a **Form Request** class.
- **`old()`**: refilling the form after a validation error.
- **Mass assignment**: `Event::create($data)` and `$event->update($data)`, protected by `$fillable`.
- **Redirect after POST**, and **flash messages** that show once.
- **Delete with confirmation**, using a small form and the browser's `confirm()`.

### The 7 resource routes

Run `php artisan route:list --except-vendor`:

| Method | URL | Name | Controller method | What it does |
|---|---|---|---|---|
| GET | `/events` | `events.index` | `index` | List events |
| GET | `/events/create` | `events.create` | `create` | Show the empty form |
| POST | `/events` | `events.store` | `store` | Save the new event |
| GET | `/events/{event}` | `events.show` | `show` | Show one event |
| GET | `/events/{event}/edit` | `events.edit` | `edit` | Show the filled-in form |
| PUT/PATCH | `/events/{event}` | `events.update` | `update` | Save the changes |
| DELETE | `/events/{event}` | `events.destroy` | `destroy` | Delete the event |

A pattern to point out: **GET methods show a page; POST, PUT and DELETE change data and then redirect.**

### Walkthrough (teaching order)

#### 1. `routes/web.php`

```php
Route::resource('events', EventController::class);
```

It replaces the two `events.index` and `events.create` routes from M1. The names are the same, so every `route('events.index')` link keeps working.

> Starting a new project? `php artisan make:controller EventController --resource --model=Event` creates the controller with all 7 empty methods already typed for you.

#### 2. Show one event: `show()` and `events/show.blade.php`

```php
public function show(Event $event): View
{
    return view('events.show', ['event' => $event]);
}
```

- **Route model binding**: the route is `/events/{event}`, and the method asks for `Event $event`. Laravel sees the matching name, finds the event with that id, and passes it in. If there's no such event, it shows a 404 page by itself. No `Event::find()` needed.
- `route('events.show', $event)` builds `/events/5`. Laravel takes the id from the model.
- The page shows the organizer through `$event->organizer->name`, the relationship from M2.

**New Bootstrap classes:** `btn-link px-0` (a button styled as a plain link, with no side padding, so it lines up with the text), `h3` (heading size 3 on any element), `d-flex gap-2` (puts Edit and Delete side by side with a small gap), and `btn-outline-danger` (a red-bordered button for dangerous actions).

#### 3. `events/index.blade.php`

Each card's title becomes a link to `route('events.show', $event)`.

#### 4. Create: `create()`, `events/create.blade.php` and `store()`

`create()` now passes the clubs for the dropdown:

```php
return view('events.create', ['clubs' => Club::orderBy('name')->get()]);
```

The form:

```blade
<form action="{{ route('events.store') }}" method="POST">
    @csrf
```

- `action` says where to send the form; `method="POST"` says how.
- `@csrf` adds a hidden field with a secret token. Laravel rejects any POST without it, so another website can't secretly submit forms on our site using a logged-in visitor's browser.
- **The club dropdown** is a `<select>` with Bootstrap's `form-select` class (the dropdown version of `form-control`). Each `<option>`'s `value` is the club's id, because that's what we store in `club_id`. The first option has `value=""`, so "Choose a club" counts as empty.
- `@selected(old('club_id') == $club->id)` writes `selected` on the option that was chosen before, so the choice survives a validation error.
- **The textarea** puts its value *between* the tags: `<textarea ...>{{ old('description') }}</textarea>`, not in a `value=""` attribute.
- **`name` is what matters to the server.** `name="title"` arrives as `$request->title`. The `id` is only for the label.

Then `store()` saves it. We wrote it in two versions in class.

##### Version 1: validate in the controller

```php
use Illuminate\Http\Request;

public function store(Request $request): RedirectResponse
{
    $data = $request->validate([
        'club_id' => ['required', 'exists:clubs,id'],
        'title' => ['required', 'string', 'max:255'],
        'description' => ['required', 'string'],
        'venue' => ['required', 'string', 'max:255'],
        'starts_at' => ['required', 'date', 'after:now'],
        'capacity' => ['nullable', 'integer', 'min:1'],
    ]);

    // TEMPORARY until M5
    $data['user_id'] = User::where('email', 'organizer@example.com')->firstOrFail()->id;

    $event = Event::create($data);

    return redirect()->route('events.show', $event)->with('success', 'Event created.');
}
```

- `validate()` checks every rule. **If anything fails, the method stops right there.** Laravel redirects back to the form, with the error messages and everything the user typed, so `@error` and `old()` work.
- If everything passes, `validate()` returns **only the validated fields**. Extra fields someone adds to the form in their browser are dropped.
- Reading the rules: `required` (must be filled), `string`, `max:255` (at most 255 characters), `exists:clubs,id` (must be an `id` in `clubs`), `date`, `after:now` (in the future), `nullable` (may be empty), `integer`, `min:1`.

It works, but the same rules are needed again in `update()`. Copying them means two places to keep in step.

##### Version 2: a Form Request (what's in the code now)

```bash
php artisan make:request EventRequest
```

`app/Http/Requests/EventRequest.php` holds the rules once:

- `authorize()` must return `true`. **The generated file says `false`**, which makes every submission fail with "403 This action is unauthorized." In M6, permissions are handled by a policy.
- `rules()` holds the same rules as version 1.
- `attributes()` gives fields friendlier names in messages: "The selected **club** is invalid" instead of "The selected club id is invalid".

The controller method gets shorter:

```php
public function store(EventRequest $request): RedirectResponse
{
    $data = $request->validated();
    ...
}
```

Type-hinting `EventRequest` instead of `Request` is the whole trick: Laravel validates **before** `store()` even starts. `$request->validated()` returns the clean data, just as `validate()` did.

##### The temporary organizer

```php
// TEMPORARY until M5 ...
$data['user_id'] = User::where('email', 'organizer@example.com')->firstOrFail()->id;
```

There's no login yet, so we can't know who is creating the event. Every new event belongs to the seeded organizer. M5 replaces this line with `auth()->id()`. `user_id` is added *after* validation on purpose: the user must never be able to choose it from the form.

#### 5. Flash messages: `components/layout.blade.php`

```php
return redirect()->route('events.show', $event)->with('success', 'Event created.');
```

- **Redirect after POST**: after saving, we send the browser to a GET page. If the user then presses refresh, they reload the details page instead of submitting the form a second time and creating a duplicate.
- `->with('success', '...')` stores a message in the session for **the next page load only**.
- The layout shows it on every page:

```blade
@if (session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
@endif
```

Because it's in the layout, every controller can flash a message and it appears without any change to the views.

#### 6. Edit: `edit()`, `events/edit.blade.php` and `update()`

The edit form is the create form with three differences:

1. `action="{{ route('events.update', $event) }}"`
2. `@method('PUT')`: HTML forms can only send GET or POST. This adds a hidden `_method=PUT` field, and Laravel treats the request as PUT, so it reaches `update()`.
3. Every field starts with the saved value: `:value="$event->title"` on `<x-input>`, `old('description', $event->description)` in the textarea, and `old('club_id', $event->club_id)` in the dropdown.

- The `:` in `:value` means "this is PHP, not text". `value="$event->title"` would print the words `$event->title`.
- `old('title', $event->title)` (inside `<x-input>`) means: the value the user just typed, if the form came back with errors; otherwise the saved value.
- `datetime-local` inputs only accept one format, `2027-01-15T10:00`, so we write `$event->starts_at->format('Y-m-d\TH:i')`. The `\T` prints a literal T.

```php
public function update(EventRequest $request, Event $event): RedirectResponse
{
    $event->update($request->validated());
    ...
}
```

The same `EventRequest` validates it. `user_id` isn't in the validated data, so the organizer never changes.

#### 7. Delete: `destroy()` and the button on the details page

```blade
<form action="{{ route('events.destroy', $event) }}" method="POST"
      onsubmit="return confirm('Delete this event? This cannot be undone.')">
    @csrf
    @method('DELETE')
    <button type="submit" class="btn btn-outline-danger">Delete</button>
</form>
```

- A link (`<a href>`) always sends GET, and GET must never change data. Browsers and search engines follow links freely. So deleting needs a form.
- `confirm()` shows the browser's OK/Cancel box. `return false` (Cancel) stops the form.
- `destroy()` deletes the event and redirects to the list with a flash message.

### Common student mistakes

| Mistake | What they see |
|---|---|
| Forgot `@csrf` | `419 Page Expired` |
| Forgot `@method('PUT')` in the edit form | `The POST method is not supported for route events/1. Supported methods: GET, HEAD, PUT, PATCH, DELETE.` |
| Left `authorize()` returning `false` | `403 This action is unauthorized.` |
| Type-hinted `Request` instead of `EventRequest`, but kept `$request->validated()` | `Method Illuminate\Http\Request::validated does not exist.` |
| Skipped validation and used `Event::create($request->all())` | An empty field reaches the database: `SQLSTATE[23000]: Integrity constraint violation: 1048 Column 'venue' cannot be null` |
| Forgot the `name` attribute on an input | "The title field is required." even though they typed a title |
| `route('events.show')` without the event | `Missing required parameter for [Route: events.show] [URI: events/{event}] [Missing parameter: event].` |
| `show(Event $item)` with route `{event}` | The names don't match, so Laravel passes an empty event: `Attempt to read property "name" on null` |
| `value="{{ $event->starts_at }}"` on the datetime input | No error, but the field shows empty. Use `->format('Y-m-d\TH:i')` |
| `value="$event->title"` without the `:` | The input literally shows `$event->title` |
| A delete *link* instead of a form | Clicking just opens the event page (GET `/events/1`) |

The validation messages students will see, with our friendlier field names:

```
The selected club is invalid.
The title field is required.
The description field is required.
The venue field is required.
The start date and time field must be a date after now.
The capacity field must be at least 1.
```

### Questions students might ask

1. **Why not validate in the browser with `required`? We already have it.**
   Browser checks are a convenience, and anyone can switch them off in the developer tools or send a request without a browser. **The server must always validate.** The `required` attributes just give faster feedback.

2. **Why `$request->validated()` and not `$request->all()`?**
   `all()` includes anything the visitor sends, even fields we never put in the form. `validated()` includes only fields that have rules and passed them.

3. **What's the difference between PUT and PATCH?**
   In theory, PUT replaces the whole record and PATCH changes part of it. Laravel routes both to `update()`, so either works here.

4. **Why redirect after saving instead of showing the page directly?**
   If we showed a page straight from the POST, pressing refresh would ask "submit the form again?" and could create a duplicate event. After a redirect, refresh just reloads a GET page.

5. **Can't I edit an event that has already happened?**
   Not with the `after:now` rule, because saving checks the date again. If organizers need that later, the rule could apply only when creating.

### Exercise

The create and edit forms repeat almost all of their fields. Move the shared fields into `resources/views/events/_form.blade.php` and use `@include('events._form')` in both. Hint: in `create()`, pass `'event' => new Event()` so the partial can always use `$event->title`. What do you need to do about `$event->starts_at->format(...)` when `starts_at` is empty?
