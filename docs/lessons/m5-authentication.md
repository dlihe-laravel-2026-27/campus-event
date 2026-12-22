# M5 Authentication

**Day 7 (morning)**

Users can register, log in and log out. Every user has a role, and new users are always students. Pages that change data now need a logged-in user, and the temporary "seeded organizer" and "seeded student" from M3 and M4 are replaced by the real logged-in user.

We write it by hand with Laravel's `Auth` facade, with no starter kit, so students see every step.

> **Authentication** = *who are you?* (this milestone). **Authorization** = *what are you allowed to do?* (M6).

## Concepts covered

- **Changing an existing table** with a migration (`Schema::table`).
- **Password hashing**, and why we never store or compare plain passwords.
- **`Auth::attempt()`, `Auth::login()`, `Auth::logout()`, `Auth::user()`, `Auth::id()`, `Auth::check()`**.
- **Sessions**: regenerating the session id on login, and invalidating it on logout.
- **Middleware**: `auth`, `guest` and `throttle`.
- **`@auth` / `@guest`** in Blade.
- **Mass assignment protection** for the `role` column.
- **Route order** when public and protected routes share a URL prefix.

## Walkthrough (teaching order)

### 1. `database/migrations/xxxx_add_role_to_users_table.php`

```bash
php artisan make:migration add_role_to_users_table --table=users
```

```php
Schema::table('users', function (Blueprint $table) {
    $table->string('role')->default('student')->after('password');
});
```

- `Schema::table` **changes** a table; `Schema::create` makes a new one. We don't edit the old users migration, because on a real server it has already run. New changes go in new migrations.
- `default('student')`: any user created without a role is a student. That's the whole "new users are students" rule, enforced by the database.
- `down()` removes the column again.

### 2. `app/Models/User.php`: keep `role` out of `$fillable`

```php
protected $fillable = ['name', 'email', 'password'];
```

Nothing new is added, and **that's the point**. Anyone can open the browser's developer tools and add `<input name="role" value="admin">` to the registration form. Because `role` isn't fillable, `User::create()` ignores it. Our `RegisterRequest` has no rule for `role` either, so `validated()` doesn't contain it. Two locks on the same door.

**Never accept `role` from a form.** Only trusted code (the seeder, or later an admin screen) sets it.

The `'password' => 'hashed'` cast (already in the model) means `User::create(['password' => 'secret123'])` stores a **hash**, a scrambled one-way version, never the password itself.

### 3. `database/seeders/DatabaseSeeder.php`

Three accounts to log in with. Every seeded password is **`password`** (from `UserFactory`).

| Email | Role |
|---|---|
| `admin@example.com` | admin |
| `organizer@example.com` | organizer |
| `student@example.com` | student |

Factories may set `role` even though it isn't fillable: factories are code we trust, so Laravel lets them fill any column.

```bash
php artisan migrate:fresh --seed
```

### 4. Register: `RegisterRequest`, `RegisterController`, `auth/register.blade.php`

**Rules:**

```php
'name' => ['required', 'string', 'max:255'],
'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
'password' => ['required', 'string', 'min:8', 'confirmed'],
```

- `unique:users,email`: one account per email.
- `confirmed`: the form must also send `password_confirmation` with the same value. That's why the form has a "Confirm password" field with exactly that `name`.

**Controller:**

```php
$user = User::create($request->validated());
Auth::login($user);
$request->session()->regenerate();
```

- `Auth::login($user)` logs the new user in, so they don't type their details twice.
- `session()->regenerate()` gives the browser a **new session id**. If an attacker had planted a session id in the victim's browser before they logged in, it stops working now. This attack is called *session fixation*.

**View:** four `<x-input>` lines. `type="password"` hides the typing. Laravel never flashes passwords back into `old()`, so the password fields start empty after an error. That's on purpose.

**New Bootstrap classes:** `justify-content-center` (centres the column in the row), `col-md-6` (half width on medium screens), `w-100` (full-width button), `mt-3` (margin on top).

### 5. Log in and out: `LoginRequest`, `LoginController`, `auth/login.blade.php`

**Log in (`store`)**:

```php
if (! Auth::attempt($request->validated(), $request->boolean('remember'))) {
    return back()
        ->withErrors(['email' => 'These details do not match our records.'])
        ->onlyInput('email');
}

$request->session()->regenerate();

return redirect()->intended(route('events.index'));
```

- `Auth::attempt(['email' => ..., 'password' => ...])` finds the user by email, **hashes the typed password and compares the hashes**, and logs them in if they match. We never compare passwords ourselves.
- The second argument is "remember me": stay logged in after closing the browser.
- **One vague message for both mistakes.** "Wrong password" would tell an attacker that the email exists.
- `withErrors()` puts our message under the email field; `onlyInput('email')` refills the email but not the password.
- `redirect()->intended(...)`: if a guest clicked "My events", they were sent to log in. After logging in they go back to "My events", not to the default page.

**Log out (`destroy`)**:

```php
Auth::logout();
$request->session()->invalidate();
$request->session()->regenerateToken();
```

Log out, throw the session away, and make a new CSRF token, so nothing from the old login can be reused. **Logout is a POST form**, not a link, because it changes something; a link could be triggered by any page that embeds it as an image.

**New Bootstrap classes:** `form-check`, `form-check-input` and `form-check-label` (a styled checkbox with its label).

### 6. `routes/web.php`: middleware

```php
Route::middleware('guest')->group(function () { /* register, login */ });

Route::middleware('auth')->group(function () {
    Route::post('/logout', ...);
    Route::resource('events', EventController::class)->except(['index', 'show']);
    Route::resource('clubs', ClubController::class);
    // My events, register, cancel
});

Route::resource('events', EventController::class)->only(['index', 'show']);
```

- **Middleware** runs before the controller and can stop the request.
  - `auth`: not logged in? You're sent to the route **named `login`**.
  - `guest`: already logged in? You're sent away from the login and register pages.
  - `throttle:5,1` on `POST /login`: at most 5 attempts per minute, then `429 Too Many Requests`. This slows down anyone guessing passwords.
- **The events resource is split in two**: browsing is public; creating, editing and deleting need a login.
- **Order matters.** The protected group comes **first**. If the public `events/{event}` route came first, a request for `/events/create` would match it, and Laravel would look for an event with the id "create" and give a 404.

The server now refuses guests even if they type the URL or send the form by hand. Hiding buttons (next step) is only for convenience.

### 7. `components/layout.blade.php`: the navbar

```blade
@guest
    Log in · Register
@else
    {{ Auth::user()->name }} · [Log out]
@endguest
```

- `@auth ... @endauth` shows content only to logged-in users; `@guest ... @endguest` only to visitors. `@guest ... @else ... @endguest` does both.
- My events and Clubs are inside `@auth`, because guests can't use them.

**New Bootstrap classes:** `navbar-text` (plain text in a navbar, lined up with the links), `ms-lg-3` (left margin on large screens only), `btn-outline-light` (white outline button, for dark backgrounds), `mt-1` (small top margin).

### 8. Replacing the temporary users

| Where | M3/M4 (temporary) | M5 |
|---|---|---|
| `EventController@store` | the seeded organizer by email | `Auth::id()` |
| `EventController@show` | the seeded student | `Auth::check() && ...where('user_id', Auth::id())` |
| `RegistrationController` | `$this->currentStudent()` | `Auth::user()` / `Auth::id()` |
| `Controller.php` | `currentStudent()` | removed |

- `Auth::id()` is the logged-in user's id; `Auth::user()` is the whole `User` model.
- In `show()`, a guest has no id, so `Auth::check() &&` makes `isRegistered` false for guests without running a query.
- `user_id` is still set **after** validation, never from the form.

### 9. `events/show.blade.php` and `events/index.blade.php`

- Guests see **Log in to register** instead of the Register button.
- **Create event**, **Edit** and **Delete** are inside `@auth`. In M6, `@can` narrows them to the right people.

## Common student mistakes

| Mistake | What they see |
|---|---|
| The login route isn't named `login` | `Route [login] not defined.` when a guest opens a protected page |
| Public `events` resource defined before the protected one | `/events/create` gives `404 Not Found` |
| Form field named `password_confirm` instead of `password_confirmation` | `The password field confirmation does not match.` |
| A logout **link** instead of a form | `The GET method is not supported for route logout. Supported methods: POST.` |
| `{{ Auth::user()->name }}` outside `@auth` | Guests get `Attempt to read property "name" on null` |
| Forgot `use Illuminate\Support\Facades\Auth;` | `Class "App\Http\Controllers\Auth" not found` |
| `User::where('password', $request->password)` to log in | Never finds anyone: the database holds hashes, not passwords. Use `Auth::attempt()` |
| Adding `'role'` to `$fillable` | **No error at all**, but anyone can make themselves an admin with the browser's developer tools |
| Too many wrong logins in a minute | `429 Too Many Requests`. Wait a minute |
| Ran `php artisan db:seed` without migrating first | `SQLSTATE[42S22]: Column not found: 1054 Unknown column 'role'`. Run `php artisan migrate:fresh --seed` |

The validation messages they will see:

```
The name field is required.
The email has already been taken.
The password field must be at least 8 characters.
These details do not match our records.
```

## Questions students might ask

1. **Can't we just store the password and compare it?**
   If the database ever leaks, every user's password leaks with it, and people reuse passwords. A hash can't be turned back into the password. `Auth::attempt()` hashes what was typed and compares the two hashes.

2. **What's the difference between `@auth` and the `auth` middleware?**
   `@auth` only hides or shows parts of a page. The middleware actually **blocks** the request on the server. Hidden buttons don't stop someone typing the URL, so we always need the middleware.

3. **Why is a new user a student even if they want to organize events?**
   Letting people choose their own role would let anyone become an admin. An admin should promote organizers. That's a good extra feature for later, but not part of registration.

4. **What does "Remember me" actually do?**
   Laravel stores a long-lived token in a cookie and in the user's `remember_token` column. When the session ends, that cookie logs them back in.

5. **Why do we regenerate the session on login?**
   To stop *session fixation*: an attacker who managed to set a known session id in your browser would otherwise share your logged-in session. A fresh id after login makes their copy useless.

## Exercise

Add a **Profile** page at `/profile` (logged-in users only) that shows the user's name, email, role and the date they joined (`created_at`, formatted like "3 March 2027"). Link to it from the user's name in the navbar. Then show the role as a Bootstrap badge next to the name: grey for student, blue for organizer, red for admin.
