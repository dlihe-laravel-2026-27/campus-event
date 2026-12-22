# M1 Layout and static pages

This milestone is taught over two days:

- **Day 1 (tag `day-01`):** a shared layout with a navbar and footer, and Home and About pages served through a controller.
- **Day 2 (tag `day-02`):** an events list from a hard-coded array, and an `<x-input>` form component. *(Notes added with day 2.)*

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
