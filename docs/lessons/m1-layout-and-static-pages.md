# M1 Layout and static pages

This milestone is taught over two days:

- **Day 1 (tag `day-01`):** a shared layout with a navbar and footer, and Home and About pages served through a controller.
- **Day 2 (tag `day-02`):** an events list from a hard-coded array, and an `<x-input>` form component used in a static form.

---

## Day 1: one layout for every page

### Concepts covered

- **Routes** connect a URL to the code that answers it.
- **Named routes** (`->name('home')`) let us write `route('home')` instead of typing the URL. If the URL changes later, the links still work.
- **Controllers** group the code that answers routes. Here, `PageController` returns views.
- **Views** are Blade files in `resources/views`. `view('home')` loads `resources/views/home.blade.php`.
- **Blade components**: a file in `resources/views/components/` becomes a tag. `components/layout.blade.php` becomes `<x-layout>`.
- **Slots**: whatever you put between `<x-layout>` and `</x-layout>` appears where the layout prints `{{ $slot }}`.
- **Props**: `@props(['title' => 'Campus Events'])` lets a page pass in a value (`<x-layout title="...">`), with a default if the page passes nothing.
- **`{{ }}`** prints a value and escapes it, so HTML a user types can never run as code on our page.

### Walkthrough (teaching order)

#### 1. `resources/views/components/layout.blade.php`

The page "frame" that every page shares: `<head>`, navbar, main area and footer.

- `@props(['title' => 'Campus Events'])` declares the `title` prop and its default.
- The `<link>` loads Bootstrap's CSS from a CDN (a public server), so there's nothing to install. `integrity` is a fingerprint of the file. If the file on the CDN were ever changed, the browser would refuse it.
- `route('home')` builds the URL from the route's name.
- `request()->routeIs('home') ? 'active' : ''` adds the `active` class to the link for the page you're on, so it's highlighted.
- `{{ $slot }}` is where each page's own content goes.
- `{{ date('Y') }}` prints the current year in the footer.
- The `<script>` at the end loads Bootstrap's JavaScript. The navbar's hamburger button needs it on small screens.

This is the point of the milestone: **the navbar exists in one file**. Add a link here and every page gets it.

**New Bootstrap classes:**

| Class | What it does |
|---|---|
| `container` | Centres the content and gives it a sensible maximum width |
| `navbar` | Base class for a navigation bar |
| `navbar-expand-lg` | Show the links in a row on large screens; fold them into a button on smaller ones |
| `navbar-dark` | Light text, for use on a dark background |
| `bg-primary` | Background in the theme's main colour (blue). Also `bg-light`, `bg-dark`, and so on |
| `navbar-brand` | The site name on the left of the navbar |
| `navbar-toggler`, `navbar-toggler-icon` | The hamburger button and its icon |
| `collapse navbar-collapse` | The part of the navbar that folds away on small screens |
| `navbar-nav`, `nav-item`, `nav-link` | The list of links, each item, and each link |
| `active` | Highlights the current link |
| `ms-auto` | "Margin start: auto". Pushes the links to the right |
| `d-flex flex-column min-vh-100` | Makes the body a vertical column at least as tall as the screen |
| `flex-grow-1` | Lets `<main>` stretch, which pushes the footer to the bottom of short pages |
| `py-4`, `py-3` | Padding on the top and bottom (y axis). The number is the size, 0 to 5 |
| `border-top` | A thin line above the footer |
| `text-center`, `text-muted` | Centred text; grey text |

**Spacing utilities in one line:** `m` = margin, `p` = padding; then `t` top, `b` bottom, `s` start (left), `e` end (right), `x` left and right, `y` top and bottom; then a size from `0` to `5`. So `mb-4` is "margin-bottom, size 4".

#### 2. `app/Http/Controllers/PageController.php`

Two methods. Each one returns a view. Create it with:

```bash
php artisan make:controller PageController
```

The `: View` after each method says what the method returns. It's optional, but it helps students (and their editor) see that the method gives back a page.

#### 3. `routes/web.php`

```php
Route::get('/', [PageController::class, 'home'])->name('home');
```

Read it aloud: "when someone visits `/` with GET, call `home()` on `PageController`, and name this route `home`."

- `use App\Http\Controllers\PageController;` at the top is required. Without it PHP doesn't know which `PageController` you mean.
- Check your routes any time with `php artisan route:list --except-vendor`.

#### 4. `resources/views/home.blade.php` and `resources/views/about.blade.php`

Each page is just `<x-layout>` around its own content. Neither page has `<html>`, `<head>` or a navbar, because the layout provides them.

**New Bootstrap classes:**

| Class | What it does |
|---|---|
| `p-5 mb-4 bg-light rounded-3` | A padded, light grey box with rounded corners (a "hero" banner) |
| `display-5` | Very large heading text |
| `fw-bold` | Bold text (font weight) |
| `lead` | Slightly larger intro paragraph |
| `btn btn-primary` | A blue button. `btn` is always needed; `btn-primary` sets the colour |
| `btn-lg` | A larger button |
| `row`, `col-md-8` | The grid. The screen is 12 columns wide; `col-md-8` takes 8 of them on medium screens and wider, and the full width on phones |
| `card`, `card-body`, `card-title`, `card-text` | A bordered box, its padded inside, its heading and its text |
| `mb-0` | No bottom margin |

### Common student mistakes

| Mistake | What they see |
|---|---|
| Component saved in `resources/views/layout.blade.php` instead of `components/` | `Unable to locate a class or view for component [layout].` |
| Writing `<layout>` instead of `<x-layout>` | No error, but the page has no navbar or styling, because the browser sees an unknown tag |
| Forgetting `{{ $slot }}` in the layout | Navbar and footer show, but the page's own content is missing |
| Typo in a route name: `route('abuot')` | `Route [abuot] not defined.` |
| Missing `use App\Http\Controllers\PageController;` in `web.php` | `Target class [PageController] does not exist.` |
| Typo in the view name: `view('hom')` | `View [hom] not found.` |
| Writing `href="/about"` by hand | Works, but breaks if the URL changes. Use `route('about')` |

### Questions students might ask

1. **Why use a controller when a closure in `web.php` works?**
   It works for one page, but `web.php` gets unreadable as the app grows. Controllers keep the code for related pages together, and the routes file stays a short list of URLs.

2. **What's the difference between `{{ }}` and `{!! !!}`?**
   `{{ }}` escapes the value: `<script>` is shown as text, not run. `{!! !!}` prints raw HTML, so anything a user typed would run on our page. Always use `{{ }}` in this project.

3. **Why does the CDN link have such a long `integrity` value?**
   It's a fingerprint of the file. If someone changed Bootstrap's file on the CDN, the fingerprint wouldn't match and the browser would refuse to load it.

4. **What does `x-` mean in `<x-layout>`?**
   It tells Blade "this is a component". Blade looks for `resources/views/components/layout.blade.php`.

5. **What happens if a page doesn't pass a `title`?**
   It uses the default from `@props`, "Campus Events".

### Exercise

Add a **Contact** page at `/contact`, named `contact`, with a `contact()` method on `PageController` and a short card with the club office's email. Add a "Contact" link to the navbar that is highlighted when you're on the page. Check that it appears on every page after you change only one file.

---

## Day 2: an events list and a reusable input

### Concepts covered

- **Passing data to a view**: `view('events.index', ['events' => $events])` makes `$events` available in the view.
- **Dot notation for folders**: `events.index` means `resources/views/events/index.blade.php`.
- **`@forelse` / `@empty`**: a loop with a built-in "nothing here" message.
- **The null coalescing operator `??`**: `$a ?? 'Unlimited'` uses `$a`, or `'Unlimited'` if `$a` is null.
- **Reusable components with props**: `<x-input>` takes `name`, `label`, `type` and `value`, so every form field is one line.
- **`$attributes`**: anything passed to a component that isn't a prop (`required`, `min="1"`) is passed through to the `<input>`.
- **`old()` and `@error`**: refill the form and show error messages after validation fails. They do nothing yet, because nothing is validated until M3, but the component is ready for it.
- **Route naming convention**: `events.index`, `events.create`. These are the names Laravel's resource routes will use in M3.

### Walkthrough (teaching order)

#### 1. `app/Http/Controllers/EventController.php`

```bash
php artisan make:controller EventController
```

- `index()` builds an array of 3 events and passes it to the view. Each event is an array with keys that match the columns we'll create in M2 (`title`, `venue`, `starts_at`, `capacity`). The club is just a name for now; in M2 it becomes its own table.
- One event has `'capacity' => null`, meaning "no limit". The view has to handle that.
- `create()` only shows the form.

**Try this live:** change `$events = [...]` to `$events = [];` and reload the page to see the empty state. Then change it back.

#### 2. `routes/web.php`

Two new named routes, `events.index` and `events.create`. Don't forget the second `use` line for `EventController`.

#### 3. `resources/views/events/index.blade.php`

- `@forelse ($events as $event)` loops over the events. If the array is empty, the `@empty` part shows instead.
- Values are read with **array** syntax, `$event['title']`. In M2 the events become objects and this changes to `$event->title`.
- `{{ $event['capacity'] ?? 'Unlimited' }}` shows the number, or "Unlimited" when it's null.

**New Bootstrap classes:**

| Class | What it does |
|---|---|
| `d-flex justify-content-between align-items-center` | Puts the heading and the button on one line, at opposite ends, vertically centred |
| `col-md-4` | One third of the row (4 of 12 columns), so 3 cards per row on medium screens; full width on phones |
| `h-100` | Height 100%, so all cards in a row are the same height |
| `badge bg-secondary` | A small grey label, used for the club name |
| `mb-1` | Small bottom margin |
| `alert alert-info` | A light blue message box. Other colours: `alert-success`, `alert-danger`, `alert-warning` |
| `col` | A column that takes whatever space is left (here, the whole row) |

#### 4. `components/layout.blade.php` and `home.blade.php`

- The navbar gets an **Events** link. `request()->routeIs('events.*')` is true on *every* route whose name starts with `events.`, so the link stays highlighted on the create page too.
- Home gets a "Browse events" button. `btn-outline-secondary` is a grey button with only a border, which makes "Learn more" less prominent than the main button.

This is the "done" test for M1: **adding one link in the layout added it to every page.**

#### 5. `resources/views/components/input.blade.php`

```blade
@props(['name', 'label', 'type' => 'text', 'value' => ''])
```

- `name` and `label` have no default, so a page must always pass them. `type` defaults to `text`, and `value` to empty.
- `<label for="...">` and `<input id="...">` use the same value, so clicking the label focuses the input. This also helps screen readers.
- `old($name, $value)` means "what the user typed last time, or else `$value`". In M3, when validation fails, the user won't have to retype everything. In the edit form, `$value` will be the event's current value.
- `@error($name) is-invalid @enderror` adds the red border only when that field has an error. `$message` inside `@error` is the error text.
- `{{ $attributes }}` prints the extra attributes the page passes, like `required`, `min="1"` and `placeholder="..."`.

**New Bootstrap classes:**

| Class | What it does |
|---|---|
| `form-label` | Styles the label and puts a small gap under it |
| `form-control` | Full-width, styled text input |
| `is-invalid` | Red border on an input with an error |
| `invalid-feedback` | The red error text under the input. It only shows when the input before it has `is-invalid` |
| `mb-3` | Space between fields |

#### 6. `resources/views/events/create.blade.php`

- Four `<x-input>` lines replace about 40 lines of repeated HTML.
- `type="datetime-local"` gives a date and time picker; `type="number"` with `min="1"` allows only positive numbers.
- The form doesn't send anything yet: the Save button is `disabled`. In M3 it gets `method="POST"`, an `action`, `@csrf`, and a club dropdown.
- `btn-link` makes the Cancel link look like a plain link, the same size as the button.

### Common student mistakes

| Mistake | What they see |
|---|---|
| Not passing the data: `return view('events.index');` | `Undefined variable $events` |
| Object syntax on an array: `$event->title` | `Attempt to read property "title" on array` |
| Writing `view('events/index')` | Works, but the Laravel convention is dots: `events.index` |
| Missing `use App\Http\Controllers\EventController;` | `Target class [EventController] does not exist.` |
| Closing `@forelse` with `@endforeach` | A PHP syntax error. `@forelse` must end with `@endforelse` |
| Leaving out a required prop: `<x-input name="title" />` | `Undefined variable $label` |
| `label for` doesn't match the input's `id` | No error, but clicking the label does nothing |
| Forgetting the `/` in `<x-input ... />` | Blade waits for `</x-input>`, and the rest of the form disappears or the page breaks |

### Questions students might ask

1. **Why put the events in the controller and not in the view?**
   The view's job is to *show* data, not to decide what it is. In M2 we replace the array with a database query in the controller, and the view barely changes.

2. **What's the difference between `@foreach` and `@forelse`?**
   They loop the same way. `@forelse` also has an `@empty` part, so you don't need a separate `@if (count($events) === 0)`.

3. **Why does the form have no errors when I click Save?**
   Nothing is submitted or validated yet. In M3 the controller validates the form, and then `@error` and `old()` start working.

4. **What does `{{ $attributes }}` do if I pass nothing extra?**
   It prints nothing. It's there so a page can add `required` or `placeholder` without us adding a new prop for every HTML attribute.

5. **Why is the route called `events.create` and not just `create`?**
   Names must be unique across the whole app. Prefixing with the resource (`events.`) avoids clashes with `clubs.create` later, and it matches what `Route::resource()` generates in M3.

### Exercise

Add a fourth event to the array with your own club, and give it no capacity limit. Then add a **Description** field to the create form using `<x-input>`. Finally, make `<x-input>` show a small grey hint under the input when a `hint` prop is passed (for example `hint="Leave empty for unlimited"` on Capacity), and nothing when it isn't. Use Bootstrap's `form-text` class.
