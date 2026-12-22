# M7 Uploads, mail, queues

**Day 8**

Two features:

1. **Posters.** An organizer can add an image when creating or editing an event. Replacing it deletes the old file.
2. **A confirmation email** when a student registers. It goes through a **queue**, so the page doesn't wait for the email to be sent. We use the `log` mailer, so emails are written to `storage/logs/laravel.log` instead of being delivered.

## Concepts covered

- **File uploads**: `enctype="multipart/form-data"`, `type="file"`, and `$request->file()` / `hasFile()`.
- **Validating files**: `image` and `max` (in kilobytes).
- **The `public` disk and `php artisan storage:link`**: where files are saved, and how the browser reaches them.
- **`Storage::disk('public')->delete()`**: cleaning up files we no longer need.
- **`$request->safe()->except()`**: validated data without one field.
- **Mailables**: a class for one kind of email, plus a Blade view for its content.
- **Queues**: `implements ShouldQueue`, the `jobs` table, `php artisan queue:work`.
- **`SerializesModels`**: why a queued job stores ids, not whole models.
- **Failed jobs**: `php artisan queue:failed` and `queue:retry`.

**New Bootstrap classes:** `card-img-top` (an image that fills the top of a card, with rounded top corners), `img-thumbnail` (an image with a thin border and padding), `w-25` (width 25% of the parent).

## Part 1: Poster upload

### 1. `app/Http/Requests/EventRequest.php`

```php
'poster' => ['nullable', 'image', 'max:2048'],
```

- `nullable`: a poster is optional.
- `image`: jpg, jpeg, png, bmp, gif or webp. Laravel looks at the file's **contents**, so renaming `cv.pdf` to `cv.jpg` doesn't fool it. SVG is not allowed, because an SVG file can contain JavaScript.
- `max:2048`: for files, `max` is in **kilobytes**, so 2 MB.

Real messages:

- "The poster field must be an image." (for a PDF or an SVG)
- "The poster field must not be greater than 2048 kilobytes."

The form field is `poster`, but the database column is `poster_path`. We validate the *file*, and store its *path*.

### 2. The forms: `events/create.blade.php` and `events/edit.blade.php`

```blade
<form action="{{ route('events.store') }}" method="POST" enctype="multipart/form-data">
    ...
    <x-input name="poster" label="Poster (optional, image up to 2 MB)" type="file" accept="image/*" />
```

- **`enctype="multipart/form-data"` is the most forgotten line of the day.** Without it the browser sends only the file's *name* as text. Laravel then says "The poster field must be an image." even for a real photo.
- Our `<x-input>` component from M1 works for files too, because `type` is one of its props.
- `accept="image/*"` only filters the file picker. It's a convenience, not security: the server still validates.
- The edit form shows the current poster with `img-thumbnail w-25`, and the label changes to "Replace poster".
- A file input can't be refilled after a validation error (browsers don't allow it), so the user picks the file again.

### 3. `app/Http/Controllers/EventController.php`

**store**:

```php
$data = $request->safe()->except('poster');
$data['user_id'] = Auth::id();

if ($request->hasFile('poster')) {
    $data['poster_path'] = $request->file('poster')->store('posters', 'public');
}

$event = Event::create($data);
```

- `safe()->except('poster')`: the validated data, without the file object. The database can't store a file in a text column.
- `store('posters', 'public')` saves the file in `storage/app/public/posters/` with a **random name** (so two `poster.jpg` files don't overwrite each other) and returns the path, such as `posters/kX9a...jpg`. That path is what we save.

**update**: the same, plus deleting the old file:

```php
$oldPosterPath = $event->poster_path;

if ($request->hasFile('poster')) {
    $data['poster_path'] = $request->file('poster')->store('posters', 'public');
}

$event->update($data);

if ($request->hasFile('poster') && $oldPosterPath) {
    Storage::disk('public')->delete($oldPosterPath);
}
```

- We delete the old file **after** saving the new one. If something failed halfway, the event would still have a working poster.
- If no new file was chosen, `poster_path` isn't in `$data`, so the existing poster stays.

**destroy**: when the event is deleted, its poster file is deleted too.

### 4. Showing the poster: `events/show.blade.php` and `events/index.blade.php`

```blade
@if ($event->poster_path)
    <img src="{{ asset('storage/' . $event->poster_path) }}" alt="Poster for {{ $event->title }}" class="card-img-top">
@endif
```

`asset('storage/posters/abc.jpg')` makes `http://localhost:8000/storage/posters/abc.jpg`. That only works after step 5.

### 5. `php artisan storage:link`

`storage/app/public` is not reachable from the browser: only the `public/` folder is. This command creates a **link** (a shortcut) from `public/storage` to `storage/app/public`. Run it once on each computer, and once on the server when deploying. The link is not committed to git (`public/storage` is in `.gitignore`).

## Part 2: Confirmation email through a queue

### 6. `app/Mail/RegistrationConfirmed.php`

Made with `php artisan make:mail RegistrationConfirmed`.

```php
class RegistrationConfirmed extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public User $user,
        public Event $event,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'You are registered: '.$this->event->title);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.registration-confirmed');
    }
}
```

- A **Mailable** is one kind of email: its subject, its view and its data.
- **Public properties** (`$user`, `$event`) are available in the view automatically.
- **`implements ShouldQueue`** is the only thing that makes it queued. Remove those two words and the same code sends the email while the user waits.
- **`SerializesModels`**: the queue stores only `User #9` and `Event #4`, not the whole objects. The worker loads them fresh from the database when it sends the email.

### 7. `resources/views/emails/registration-confirmed.blade.php`

Plain HTML, not `<x-layout>`. Email programs don't load Bootstrap from a CDN, and the navbar makes no sense in an email. We still escape everything with `{{ }}`: an event title like `<b>night</b>` shows as text.

`route('events.show', $event)` builds a full address from `APP_URL` in `.env`. That's why `APP_URL` must be right: the queue worker isn't handling a browser request, so it has no other way to know the website's address.

### 8. `app/Http/Controllers/RegistrationController.php`

```php
$event->attendees()->attach(Auth::id());

Mail::to(Auth::user())->send(new RegistrationConfirmed(Auth::user(), $event));
```

- `Mail::to($user)` uses the user's `email` (and `name`) for the address.
- Because the Mailable is `ShouldQueue`, `send()` doesn't send anything. It adds a row to the **`jobs`** table and returns at once.
- It comes **after** the duplicate and capacity checks, so a refused registration sends no email.

### 9. Running the queue

`.env` already has:

```
QUEUE_CONNECTION=database
MAIL_MAILER=log
```

- `database`: waiting jobs are rows in the `jobs` table (its migration came with Laravel).
- `log`: the "sent" email is written to `storage/logs/laravel.log`.

Use two terminals:

```bash
php artisan serve        # terminal 1: the website
php artisan queue:work   # terminal 2: the worker, which sends waiting jobs
```

**Demo it:** stop the worker, register for an event, then show the row in the `jobs` table (TablePlus, or `php artisan tinker` and `DB::table('jobs')->count()`). Start the worker: it prints `App\Mail\RegistrationConfirmed ... DONE`, the row is gone, and the email is at the bottom of the log:

```bash
tail -n 40 storage/logs/laravel.log
```

## Common student mistakes

| Mistake | What happens |
|---|---|
| No `enctype="multipart/form-data"` on the form | "The poster field must be an image." even for a real photo. |
| Forgot `php artisan storage:link` | The poster saves, but the page shows a broken image (404 for `/storage/posters/...`). |
| `store('posters')` without `'public'` | The file goes to `storage/app/private/posters`, which the browser can never reach: broken image. |
| A photo bigger than PHP's `upload_max_filesize` (2 MB by default) | "The poster failed to upload." PHP drops the file before Laravel sees it. |
| Not deleting the old poster in `update()` | No error. The `storage/app/public/posters` folder fills up with images nothing uses. |
| `$request->validated()` instead of `safe()->except('poster')` | No error: Eloquent skips `poster`, because it isn't in `$fillable`. But it hides the intent, so prefer `except()`. |
| Worker not running | No error. The email never appears, and the row waits in `jobs`. |
| Changed the Mailable or its view while the worker runs | The worker still runs the **old** code. Stop it with Ctrl+C and start it again (or `php artisan queue:restart`). |
| Wrong view name in `content()` | The page works, but the worker prints `FAIL`. The error, `View [emails.registration-confirmd] not found.`, is in the `failed_jobs` table. See it with `php artisan queue:failed`, fix it, then run `php artisan queue:retry all`. |
| `new RegistrationConfirmed($event)` (forgot the user) | `Too few arguments to function App\Mail\RegistrationConfirmed::__construct(), 1 passed ... and exactly 2 expected` |
| Forgot `implements ShouldQueue` | No error, and with the `log` mailer you won't notice. But with a real mail server, every registration waits a second or more for the email to be sent. |

## Questions students might ask

**1. Why not save the image in the database?**
Databases are slow and heavy for large files. Files go on the disk (or a cloud service like S3 later), and the database keeps only the short path.

**2. Why a random file name, not the original name?**
Two organizers could both upload `poster.jpg`, and the second would overwrite the first. The original name can also contain odd characters, or be chosen to cause trouble.

**3. What happens to the poster files when an admin deletes a whole club?**
The database deletes the club's events (`cascadeOnDelete`), but the database doesn't know about files, so those posters stay on the disk. A fix would be to delete each event's poster in `ClubController::destroy()` before deleting the club. That would be a good exercise.

**4. What if the event is deleted before the queued email is sent?**
`SerializesModels` tries to load the event by its id, can't find it, and the job fails into `failed_jobs`. That's usually right: there's no point confirming a registration for an event that no longer exists.

**5. How do I send real emails later?**
Change `MAIL_MAILER` (and `MAIL_HOST`, `MAIL_USERNAME`, etc.) in `.env` to a real mail service. The Mailable and the controller don't change at all. That's the point of the mailer setting.

## Exercise

Add a **"Remove poster"** checkbox to the edit form, shown only when the event has a poster. When it is ticked (and no new file is chosen), delete the file and set `poster_path` to `null`.

Hints: add `'remove_poster' => ['nullable', 'boolean']` to `EventRequest`, use `$request->boolean('remove_poster')` in `update()`, and don't forget `except()`.
