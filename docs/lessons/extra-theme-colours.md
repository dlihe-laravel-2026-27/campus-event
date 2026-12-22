# Extra: Theme colours from the logo

The app now uses the institute's colours instead of Bootstrap's blue:

| Colour | Hex | Used for |
|---|---|---|
| Red | `#C32146` | navbar, primary buttons, links, current page number, form focus glow |
| Dark red | `#9C1A38` | buttons and links on hover |
| Gold | `#F0BB45` | the site name in the navbar, club badges |

Both colours were measured from the logo image itself.

## Concepts covered

- **CSS variables**: Bootstrap 5.3 keeps its colours in variables whose names start with `--bs-`.
- **Overriding instead of adding**: we give Bootstrap's variables new values, and the classes we already use change colour. No class in the views had to change, except the badge colour.
- **Load order**: a CSS file loaded later wins over an earlier one.
- **`asset()`**: the URL of a file in the `public/` folder.
- **Contrast**: text must stay readable on the new background.

**New Bootstrap class:** `text-bg-warning` (a "warning" background with dark text that stays readable on it). We made "warning" gold, so the club badges are gold.

## Walkthrough (teaching order)

### 1. `public/css/theme.css`

```css
:root {
    --bs-primary: #c32146;
    --bs-primary-rgb: 195, 33, 70;
    --bs-link-color: #c32146;
    --bs-link-color-rgb: 195, 33, 70;
    ...
    --bs-warning: #f0bb45;
    --bs-warning-rgb: 240, 187, 69;
}
```

- `:root` means "the whole page": every element can read these variables.
- Why both `#c32146` **and** `195, 33, 70`? They are the same colour written two ways. Bootstrap uses the `-rgb` form where it needs to add transparency, for example `bg-primary` is `rgba(var(--bs-primary-rgb), 1)`. If you change only one of them, part of the site stays blue.

Then a few Bootstrap parts that set their colours on their own class, not on `:root`:

- `.btn-primary`: the normal, hover, pressed and disabled colours (`--bs-btn-bg`, `--bs-btn-hover-bg`, ...).
- `.pagination`: the current page number.
- `.form-control:focus`, `.form-select:focus` and `.form-check-input:checked`: the glow while typing, and ticked checkboxes. In Bootstrap's file these are fixed colours, not variables, so we replace the colour itself.
- `.navbar-brand`: the gold site name.
- `.navbar-dark`: Bootstrap's navbar links are white at 55% opacity, which is hard to read on red. We made them 90%.

The file is in `public/`, not `resources/css/`: files in `public/` are served to the browser as they are, with no build step. Our Bootstrap comes from a CDN too, so we don't need Vite for CSS.

### 2. `resources/views/components/layout.blade.php`

```blade
<link href="https://cdn.jsdelivr.net/.../bootstrap.min.css" rel="stylesheet" ...>
<link href="{{ asset('css/theme.css') }}" rel="stylesheet">
```

**Order matters.** When two rules set the same thing equally strongly, the one loaded later wins. Put `theme.css` above Bootstrap and nothing changes.

`asset('css/theme.css')` gives `http://localhost:8000/css/theme.css`, the file in `public/css/`.

Because every page uses `<x-layout>`, this one line changes the colours everywhere. That's M1's "change it in one place" again.

**The logo beside the site name.** The image is saved as `public/images/logo.jpg`:

```blade
<a class="navbar-brand d-flex align-items-center" href="{{ route('home') }}">
    <img src="{{ asset('images/logo.jpg') }}" alt="Dalai Lama Institute for Higher Education logo"
         width="40" height="40" class="rounded-circle me-2">
    Campus Events
</a>
```

- `asset('images/logo.jpg')`: the same as the CSS file, a file in `public/`.
- `d-flex align-items-center` on the link puts the logo and the name on one line, centred vertically.
- `rounded-circle` cuts the square image into a circle, which hides the image's white corners on the red navbar.
- `width` and `height` let the browser reserve the space before the image arrives, so the navbar doesn't jump.
- `alt` is read out by screen readers, and shown if the image can't load.

**New Bootstrap class:** `rounded-circle` (rounds an element into a circle).

### 3. Club badges: `events/index.blade.php` and `events/show.blade.php`

`badge bg-secondary` (grey) became `badge text-bg-warning` (gold, with dark text).

## Common student mistakes

| Mistake | What happens |
|---|---|
| `theme.css` linked **before** Bootstrap | Nothing changes. Bootstrap loads second and wins. |
| Changed `--bs-primary` but not `--bs-primary-rgb` | The navbar (`bg-primary`) stays blue, while other parts change. |
| Put the file in `resources/css/` and linked `asset('css/theme.css')` | 404 for the CSS file: `asset()` only reaches `public/`. |
| The browser still shows the old colours | It cached the old file. Hard-refresh: Cmd+Shift+R (Mac) or Ctrl+F5 (Windows). |
| Light text on the gold background | Hard to read. `text-bg-warning` picks dark text for you. |

## Questions students might ask

**1. Why not just write `.navbar { background: red; }`?**
That changes the navbar only. By changing `--bs-primary`, every `bg-primary`, `btn-primary`, link and focus glow changes together, and they always match.

**2. Is red safe for buttons? Red often means "danger".**
Our "danger" buttons (Delete) are outlined (`btn-outline-danger`) and always ask for confirmation, so they still look different. Bootstrap's own red is a bit brighter than the logo's.

**3. How did you get the exact colours?**
From the logo image's pixels. Any colour-picker tool (the browser's DevTools, or a design app) shows a pixel's hex code.

## Exercise

Make the footer use the logo's colours: a red background with white text. Use only Bootstrap classes in `layout.blade.php`, with no new CSS. (Hint: two classes, one for the background and one for the text.)
