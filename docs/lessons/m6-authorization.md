# M6 Authorization

**Day 7 (afternoon)**

In M5 the app learned *who you are*. Now it decides *what you are allowed to do*:

| Who | Create events | Edit / delete an event | Create / edit / delete clubs |
|---|---|---|---|
| Guest | no (sent to login) | no (sent to login) | no (sent to login) |
| Student | no (403) | no (403) | no (403) |
| Organizer | yes | **only their own** | no (403) |
| Admin | yes | any event | yes |

Every rule is checked twice: once in the view, to hide buttons the user can't use, and once on the server, to refuse the request with **403 Forbidden**. Only the server check is security. The hidden button just keeps the page tidy.

## Concepts covered

- **Authentication vs authorization**: logged in (M5) is not the same as allowed (M6).
- **Policies**: one class per model, one method per action, each returning `true` or `false`.
- **Policy discovery**: Laravel matches `EventPolicy` to `Event` by name, so nothing needs registering.
- **`Gate::authorize()`** in a controller: stops with 403 when the policy says no.
- **`$user->can()`** in a Form Request's `authorize()`: runs *before* validation.
- **`@can` / `@endcan`** in Blade: hides parts of the page.
- **Passing the model or the class**: `can('update', $event)` for an event that exists, `can('create', Event::class)` when there is none yet.
- **HTTP status 403 Forbidden** vs a redirect to the login page.

No new Bootstrap classes in this milestone.

## Walkthrough (teaching order)

### 1. `app/Models/User.php`: role helpers

```php
public function isAdmin(): bool
{
    return $this->role === 'admin';
}

public function isOrganizer(): bool
{
    return $this->role === 'organizer';
}
```

These don't give us anything new: `$user->role === 'admin'` works too. But the policies and views now read like English, and if the role names ever change, only these two methods change.

### 2. `app/Policies/EventPolicy.php`

Made with `php artisan make:policy EventPolicy --model=Event`. The generator writes seven methods. We deleted the ones we don't use (`viewAny`, `view`, `restore`, `forceDelete`), because everyone may view events and we never restore anything.

```php
public function create(User $user): bool
{
    return $user->isOrganizer() || $user->isAdmin();
}

public function update(User $user, Event $event): bool
{
    return $user->id === $event->user_id || $user->isAdmin();
}

public function delete(User $user, Event $event): bool
{
    return $this->update($user, $event);
}
```

Points to make:

- The **first parameter is always the logged-in user**. Laravel passes it for us. We only pass the rest.
- `create` has **no `$event`**: the event doesn't exist yet. The question is only "may this *kind* of user create events?"
- `update` is the "**only their own**" rule: `user_id` is the organizer we saved in `store()` since M5.
- `delete` reuses `update`, so the rule is written once.
- **Guests never reach a policy.** The policy methods take `User $user`, not `?User $user`, so Laravel answers "no" for a guest. And the `auth` middleware has already sent guests to the login page.

### 3. `app/Policies/ClubPolicy.php`

The same idea, simpler: every method returns `$user->isAdmin()`. There's no `viewAny` or `view`, because any logged-in user may look at the clubs list. Only managing clubs is limited.

### 4. Controllers: `Gate::authorize()`

`EventController`:

```php
public function create(): View
{
    Gate::authorize('create', Event::class);
    // ...
}

public function edit(Event $event): View
{
    Gate::authorize('update', $event);
    // ...
}

public function destroy(Event $event): RedirectResponse
{
    Gate::authorize('delete', $event);
    $event->delete();
    // ...
}
```

`ClubController` does the same in `create`, `edit` and `destroy`.

- `Gate::authorize('update', $event)` means "find the policy for `$event` (EventPolicy), call its `update` method, and if it returns false, stop with 403".
- The check goes **first**, before anything is loaded or changed.
- Why check `edit` too, not only `update`? Without it, anyone could open `/events/5/edit` and see the form, even though saving would fail.

> In older Laravel tutorials you'll see `$this->authorize('update', $event)`. Since Laravel 11 the base `Controller` is empty and has no `authorize()` method, so we use the `Gate` facade instead. It does the same thing.

### 5. Form Requests: `authorize()`

`store` and `update` already use a Form Request, so the check goes there. Since M3, `authorize()` has returned `true`. Now:

```php
public function authorize(): bool
{
    $event = $this->route('event');

    if ($event === null) {
        return $this->user()->can('create', Event::class);
    }

    return $this->user()->can('update', $event);
}
```

- One `EventRequest` serves both forms. `$this->route('event')` is the event from the URL (`PUT /events/5`), thanks to route model binding. For `POST /events` there is no `{event}` in the URL, so it is `null`.
- `$this->user()` is the logged-in user, the same as `Auth::user()`.
- When `authorize()` returns `false`, Laravel answers 403 **before validation runs**. A student who sends an empty form gets 403, not "The title field is required." There's no point telling someone how to fix a form they aren't allowed to send.

`ClubRequest` follows the same pattern with `Club::class` and `$this->route('club')`.

### 6. Views: `@can`

`events/index.blade.php`:

```blade
@can('create', App\Models\Event::class)
    <a href="{{ route('events.create') }}" class="btn btn-primary">Create event</a>
@endcan
```

`events/show.blade.php`: the Edit and Delete buttons are wrapped in `@can('update', $event) ... @endcan` (this replaces the `@auth` from M5).

`clubs/index.blade.php` and `clubs/show.blade.php`: "Create club", Edit and Delete are wrapped in `@can` with the ClubPolicy.

- `@can` calls **the same policy** as the controller, so the button and the server never disagree.
- In Blade we write the full class name `App\Models\Event::class`, because a view has no `use` lines.
- For guests, `@can` is simply false, so no extra `@auth` is needed.

**Demo it:** log in as the student, copy an edit URL such as `/events/1/edit` into the address bar, and show the **403 | This action is unauthorized.** page. That's why hiding the button isn't enough.

### 7. `database/seeders/DatabaseSeeder.php`

A second organizer, **Omar Organizer** (`organizer2@example.com`), gets 5 of the 20 events, and Olivia keeps 15. Now we can log in as one organizer and see that the other's events have no Edit button and return 403.

`merge()` joins the two collections of events, so the student registrations below still choose from all 20.

## Common student mistakes

| Mistake | What happens |
|---|---|
| Hiding the button with `@can` but not adding `Gate::authorize()` in the controller | No error at all. A student can still type `/events/5/edit` or send the form with a tool. **Always test by typing the URL.** |
| Leaving `return true;` in the Form Request's `authorize()` | Same silent hole: the edit page is protected, but `PUT /events/5` still saves. |
| Using `$this->authorize(...)` in the controller | `Call to undefined method App\Http\Controllers\EventController::authorize()` |
| Forgetting `use Illuminate\Support\Facades\Gate;` | `Class "App\Http\Controllers\Gate" not found` |
| Adding an `Event $event` parameter to `create()` in the policy | `Too few arguments to function App\Policies\EventPolicy::create(), 1 passed ... and exactly 2 expected` |
| Writing `@can('create', Event::class)` in Blade without the namespace | No error, and the button never shows, not even for admins. `Event::class` just becomes the text `"Event"`, and Laravel has no policy for that. |
| Naming the policy `EventsPolicy` or putting it outside `app/Policies` | Laravel can't find it, so it answers "no" to everyone: **403 for every user, admins included.** |
| `return $this->role = 'admin';` (one `=`) in `isAdmin()` | No error. It *sets* the role and returns `'admin'`, which counts as true, so **everyone is an admin**. |
| Running the new seeder without `migrate:fresh` | `Integrity constraint violation: 1062 Duplicate entry 'admin@example.com' for key 'users.users_email_unique'` |

## Questions students might ask

**1. Why not just check `if (Auth::user()->role !== 'admin') abort(403);` in the controller?**
That works, but the same rule is then copied into the controller, the Form Request and the views. With a policy the rule lives in one place, and `Gate::authorize`, `$user->can` and `@can` all ask it.

**2. What is the difference between being sent to the login page and getting 403?**
The login redirect means "we don't know who you are" (the `auth` middleware, from M5). 403 means "we know who you are, and you aren't allowed" (the policy, M6).

**3. How does Laravel know that EventPolicy belongs to Event?**
By name: model `App\Models\Event` → policy `App\Policies\EventPolicy`. Follow the naming and you don't have to register anything.

**4. Why does an admin pass the "only their own" check?**
Because of the `|| $user->isAdmin()` in `update()`. Read it out loud: "the user is the organizer, **or** the user is an admin."

**5. Can a student become an organizer?**
Not from the app yet: `role` isn't in `$fillable`, and no page changes it. For now an admin would change it in the database, or in `php artisan tinker`: `$u = User::where('email', '...')->first(); $u->role = 'organizer'; $u->save();` Setting the property directly works even though `role` isn't fillable, because `$fillable` only limits `create()` and `update()` with an array.

## Exercise

Show a small **"Your event"** badge on the event cards in `events/index.blade.php`, only for events the logged-in user organizes. Use `@can`. Which policy method answers "is this the user's event"?

Bonus: an admin can edit every event, so with `@can` the badge shows on every card for the admin. If the badge should mean "*I* organize it", change the condition to `@if (Auth::id() === $event->user_id)`, and explain to the class why that isn't an authorization check.
