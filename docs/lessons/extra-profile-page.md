# Extra: Profile page

A logged-in user can open **their own** profile by clicking their name in the navbar. There they can change their name and email, and change their password. Their role is shown but can't be changed here.

## Concepts covered

- **Routes without an id**: `/profile` is always "the logged-in user's profile".
- **Why that is safe**: no other user's id ever appears in the URL, so there is nothing to change.
- **`Rule::unique()->ignore()`** with the user's own id (we used it for clubs on day 5).
- **The `current_password` rule**: asking for the old password before setting a new one.
- **`different:`**: the new password must not be the old one.
- **Two forms on one page**, each with its own route and Form Request.
- **`autocomplete`** on password fields.

No new Bootstrap classes. The page reuses `card`, `row`/`col-md-6`, `h-100`, `badge` and `text-bg-warning`.

## Walkthrough (teaching order)

### 1. `routes/web.php`

Inside the `auth` group:

```php
Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');
```

Compare with events: `/events/{event}/edit` has an id, because there are many events and you choose one. There is only one "my profile", so **no `{user}` in the URL**.

That is also the security: if the URL were `/users/5/edit`, a student could try `/users/6/edit`, and we would need a policy to stop them. With `/profile` there's nothing to try.

Why not `Route::resource`? A resource is for a list of things (index, create, show, ...). A profile has no list and no "create". (Laravel has `Route::singleton()` for exactly this case. We wrote the three routes by hand, which is easier to read.)

### 2. `app/Http/Requests/ProfileRequest.php`

```php
'name' => ['required', 'string', 'max:255'],
'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($this->user()->id)],
```

- `unique` stops a user taking an email someone else already has: "The email has already been taken."
- **`ignore($this->user()->id)`**: skip **my own** row. Without it, pressing Save without changing the email fails, because my email is already in the table (mine!). It's the same as `ClubRequest` on day 5, where we ignored the club being edited.
- **There is no rule for `role`**, so `validated()` never contains it. And `role` isn't in `$fillable` either (M5). Two locks on the same door.

### 3. `app/Http/Requests/PasswordRequest.php`

```php
'current_password' => ['required', 'current_password'],
'password' => ['required', 'string', 'min:8', 'confirmed', 'different:current_password'],
```

- **`current_password`** is a built-in rule. It checks the typed text against the logged-in user's saved (hashed) password. Why ask for it? If someone walks up to a computer that was left logged in, they can't change the password and lock the owner out.
- `confirmed`: the form must send a matching `password_confirmation`, as on the register form.
- `different:current_password`: the new password must actually be new.
- `attributes()` renames `password` to "new password" in the messages.

Real messages:

- "The password is incorrect." (wrong current password)
- "The new password field confirmation does not match."
- "The new password field and current password must be different."

### 4. `app/Http/Controllers/ProfileController.php`

```php
public function edit(): View
{
    return view('profile.edit', ['user' => Auth::user()]);
}

public function update(ProfileRequest $request): RedirectResponse
{
    Auth::user()->update($request->validated());
    return redirect()->route('profile.edit')->with('success', 'Your details are saved.');
}

public function updatePassword(PasswordRequest $request): RedirectResponse
{
    Auth::user()->update([
        'password' => $request->validated('password'),
    ]);
    return redirect()->route('profile.edit')->with('success', 'Your password is changed.');
}
```

- Every method uses **`Auth::user()`**, never an id from the request.
- `validated('password')` takes just that one field.
- We **don't** call `Hash::make()`: the `'password' => 'hashed'` cast in the User model (M5) hashes it on save. (If you do call `Hash::make()`, nothing breaks: the cast sees the value is already hashed and leaves it alone. It's just an extra line.)

### 5. `resources/views/profile/edit.blade.php`

Two cards side by side (`col-md-6`), each with its own form:

- **Your details**: `<x-input>` for name and email, filled with `:value="$user->name"`. Our component uses `old()` first, so after an error the user's typing wins over the saved value.
- **Change password**: three password fields with `autocomplete="current-password"` or `"new-password"`. That tells password managers which field is which, so they offer to save the new password instead of filling in the old one.
- The role is shown as a badge, with `ucfirst()` turning "student" into "Student".

Two forms on one page don't mix up their errors here, because their field names are all different (`name`, `email` vs `current_password`, `password`).

### 6. `resources/views/components/layout.blade.php`

The user's name in the navbar was plain text. It is now a link to `/profile`, highlighted while on that page:

```blade
<a class="nav-link ms-lg-3 {{ request()->routeIs('profile.*') ? 'active' : '' }}" href="{{ route('profile.edit') }}">{{ Auth::user()->name }}</a>
```

### 7. `tests/Feature/ProfileTest.php`

Seven tests:

- a guest is sent to login
- a user sees their profile
- name and email change
- saving with the same email works (this proves `ignore()` is there)
- someone else's email is refused
- adding `role=admin` to the form changes nothing
- the password changes only with the right current password, and `Hash::check()` proves the new one works

## Common student mistakes

| Mistake | What happens |
|---|---|
| `unique:users,email` without `ignore()` | Saving the form without changing the email: "The email has already been taken." |
| `'password' => $request->input('password')` instead of `validated('password')` | Works, but skips the habit of saving only checked data. Use `validated()`. |
| `/users/{user}/edit` with route model binding and no policy | Any user can change any other user's profile by changing the number in the URL. |
| Adding a `role` dropdown "just for admins" to this form | Students can add the same field in DevTools. If `role` were fillable and validated, they'd become admin. Role changes belong on an admin-only page with a policy. |
| `$this->user()->id` written as `$this->route('user')` | `ignore(null)` ignores nothing: "already taken" for your own email. There is no `{user}` in this route. |
| No `current_password` rule | No error, but anyone at a logged-in computer can change the password. |
| Forgot `@method('PUT')` | `The POST method is not supported for route profile. Supported methods: GET, HEAD, PUT.` |

## Questions students might ask

**1. Why can't users change their own role?**
Then every student would make themselves an admin. A role is given by the institute, not chosen.

**2. If I change my email, do I log in with the new one?**
Yes, from the next login. You stay logged in now, because the session remembers your user id, not your email.

**3. After changing my password, am I logged out on my other devices?**
Not yet. Laravel can do it with `Auth::logoutOtherDevices($password)`, together with the `auth.session` middleware. That's a good next step for a real app.

**4. Shouldn't a new email be verified?**
In a real app, yes: send a link to the new address and only switch after it's clicked. Laravel has `MustVerifyEmail` for this. We kept it out to stay simple.

**5. Where would "delete my account" go?**
A third form on this page, with `DELETE /profile`, also asking for the current password, then `Auth::logout()` and `$user->delete()`. Think about what should happen to the events an organizer created.

## Exercise

Show two numbers on the profile page: **"Registered for: 3 events"**, and, only for organizers and admins, **"Organizing: 5 events"**.

Use `loadCount(['registeredEvents', 'organizedEvents'])` in `edit()`, and `@can('create', App\Models\Event::class)` around the second line. Add a test for each.
