# M2 Database

**Tag:** `day-03`

The events page stops using a hard-coded array and reads real rows from MySQL. We create the `clubs` and `events` tables, models to talk to them, factories to invent test data, and a seeder that fills the database with one command.

## Concepts covered

- **Migrations**: PHP files that create or change tables. They live in version control, so every student's database ends up the same.
- **Foreign keys**: `club_id` on an event points at a row in `clubs`. The database refuses an event whose club doesn't exist.
- **Models (Eloquent)**: one class per table. `Event::all()` reads the `events` table; `$event->title` reads a column.
- **Mass assignment and `$fillable`**: which columns `Model::create([...])` is allowed to fill.
- **Casts**: turn a column into a richer PHP type. `starts_at` becomes a date object we can `->format()`.
- **Relationships**: `$event->club` gives the event's club; `$club->events` gives a club's events.
- **Factories and Faker**: generate realistic fake rows for testing and demos.
- **Seeders**: a script that fills the database with starting data.
- **Pagination**: `->paginate(9)` returns 9 events plus everything needed for page links.
- **Eager loading**: `with('club')` loads all the clubs in one query, instead of one query per event.

## Before the lesson

Check `.env` points at an existing, empty database:

```
DB_CONNECTION=mysql
DB_DATABASE=campus-event
```

Create the database in your MySQL client first if it doesn't exist yet. Laravel doesn't create it for you.

## Walkthrough (teaching order)

### 1. Generate the files

```bash
php artisan make:model Club -mf
php artisan make:model Event -mf
```

`-m` also creates a migration and `-f` a factory. Order matters: **clubs before events**, because an event points at a club. The migration's file name starts with a timestamp, and migrations run in that order.

### 2. `database/migrations/xxxx_create_clubs_table.php`

```php
$table->id();
$table->string('name');
$table->string('slug')->unique();
$table->text('description')->nullable();
$table->timestamps();
```

- `id()` creates an auto-incrementing `id` column, the primary key.
- `string` is up to 255 characters; `text` is for longer writing.
- `unique()` makes the database refuse two clubs with the same slug.
- `nullable()` allows the column to be empty (`NULL`).
- `timestamps()` adds `created_at` and `updated_at`, which Laravel fills in for us.
- A **slug** is the name made safe for URLs: "Robotics Club" becomes `robotics-club`.
- `down()` undoes `up()`. It runs on `php artisan migrate:rollback`.

### 3. `database/migrations/xxxx_create_events_table.php`

```php
$table->foreignId('club_id')->constrained()->cascadeOnDelete();
$table->foreignId('user_id')->constrained()->cascadeOnDelete();
```

- `foreignId('club_id')` creates the column. `constrained()` adds the foreign key and guesses the table from the name: `club_id` points at `clubs.id`.
- `cascadeOnDelete()`: when a club is deleted, its events are deleted too. Without it, the database would refuse to delete a club that still has events.
- `user_id` is the organizer. The `users` table already exists, from Laravel's own first migration.
- `dateTime('starts_at')` stores date and time together.
- `unsignedInteger('capacity')->nullable()`: unsigned means no negative numbers; `NULL` means unlimited.
- `poster_path` stays empty until M7.

Run it:

```bash
php artisan migrate
```

### 4. `app/Models/Club.php`

```php
protected $fillable = ['name', 'slug', 'description'];

public function events(): HasMany
{
    return $this->hasMany(Event::class);
}
```

- Laravel guesses the table from the class name: `Club` uses `clubs`.
- **`$fillable`** is a safety list. `Club::create($request->all())` would otherwise let a user fill *any* column, including ones they should never set (like `role` in M5). Only the listed columns can be filled this way.
- `hasMany`: one club has many events. Laravel looks for `club_id` on the `events` table.

> **Note for the curious:** the Laravel 13 skeleton writes this as an attribute above the class, `#[Fillable(['name', 'email'])]`. It does exactly the same thing. We use the `$fillable` property everywhere because that's what most tutorials and answers online show.

### 5. `app/Models/Event.php`

- `$fillable` lists every column we'll fill from forms or factories.
- `casts()` with `'starts_at' => 'datetime'` turns the stored text `2027-01-15 10:00:00` into a Carbon date object. That's why the view can call `->format(...)`.
- `club()` is `belongsTo`, the other side of `hasMany`: each event belongs to one club, through `club_id`.
- `organizer()` is also `belongsTo`, but the method name doesn't match the column. Laravel would look for `organizer_id`, so we tell it: `belongsTo(User::class, 'user_id')`.

### 6. `app/Models/User.php`

- `organizedEvents()`: `hasMany(Event::class)`. Laravel looks for `user_id` on events, which is what we have.
- `$fillable` and `$hidden` changed from attributes to properties, to match our other models. `$hidden` keeps the password out of any array or JSON version of a user.

### 7. `database/factories/ClubFactory.php` and `EventFactory.php`

A factory describes one fake row. `fake()` is Faker, a library that invents names, sentences, dates and numbers.

- `fake()->unique()->words(2, true)` gives two random words, never the same pair twice.
- `Str::slug($name)` turns the name into a slug.
- In `EventFactory`, `'club_id' => Club::factory()` means "if no club is given, make one". The seeder passes real clubs, so no extra clubs are made.
- `fake()->optional(0.75)->numberBetween(10, 100)` gives a number 75% of the time and `null` the rest, so some events are unlimited.
- `dateTimeBetween('+1 week', '+3 months')` picks a future date; `->setTime(...)` moves it to a sensible hour.

Try a factory in Tinker:

```bash
php artisan tinker
>>> App\Models\Club::factory()->make()
```

`make()` builds the object without saving it; `create()` saves it.

### 8. `database/seeders/DatabaseSeeder.php`

- Creates one organizer user. It's a normal user for now, because the `role` column arrives in M5.
- Creates the 3 clubs by name, so the names are readable in class.
- `Event::factory()->count(20)->create([...])` makes 20 events. The `fn () =>` runs once per event, so each event gets a random club. Without `fn`, all 20 would get the same club.

Run everything from scratch:

```bash
php artisan migrate:fresh --seed
```

`migrate:fresh` **drops every table** in the database and runs all migrations again, then `--seed` runs the seeder. It's perfect while developing, and a disaster on a real server. Never run it there.

### 9. `app/Providers/AppServiceProvider.php`

```php
Paginator::useBootstrapFive();
```

Laravel's page links are styled for Tailwind by default. This one line switches them to Bootstrap 5 for the whole app.

### 10. `app/Http/Controllers/EventController.php`

```php
$events = Event::with('club')
    ->orderBy('starts_at')
    ->paginate(9);
```

- `orderBy('starts_at')`: the soonest first.
- `paginate(9)`: 9 per page (3 rows of 3 cards). It reads `?page=2` from the URL by itself.
- **`with('club')` (eager loading).** The view shows each event's club name. Without `with`, Laravel runs 1 query for the events and then 1 more *for every card* to fetch its club: 10 queries for 9 cards. This is called the **N+1 problem**. With `with('club')` it fetches all those clubs in 1 query. We cover this properly in M4.

### 11. `resources/views/events/index.blade.php`

Compared with M1:

| M1 (array) | M2 (model) |
|---|---|
| `$event['title']` | `$event->title` |
| `$event['club']` | `$event->club->name` |
| `$event['starts_at']` | `$event->starts_at->format('D j M Y, g:i A')` |

- `format('D j M Y, g:i A')` gives "Fri 15 Jan 2027, 10:00 AM". `D` = short day name, `j` = day number, `M` = short month, `Y` = year, `g:i A` = 12-hour time with AM/PM.
- `{{ $events->links() }}` prints the page links under the cards.

**New Bootstrap classes:** none are written by hand. `->links()` produces `pagination`, `page-item` and `page-link` (the row of page buttons, each button, and its link), and `active` (the current page). That's why we had to tell Laravel to use Bootstrap.

## Common student mistakes

| Mistake | What they see |
|---|---|
| The database in `.env` doesn't exist | `SQLSTATE[HY000] [1049] Unknown database 'campus-event'` |
| Wrong MySQL password in `.env` | `SQLSTATE[HY000] [1045] Access denied for user 'root'@'localhost'` |
| Forgot to run `php artisan migrate` | `SQLSTATE[42S02]: Base table or view not found: 1146 Table 'campus-event.events' doesn't exist` |
| Events migration created before clubs | `SQLSTATE[HY000]: General error: 1824 Failed to open the referenced table 'clubs'` |
| A column missing from `$fillable` | `Add [name] to fillable property to allow mass assignment on [App\Models\Club].` |
| No `datetime` cast on `starts_at` | `Call to a member function format() on string` |
| `->get()` instead of `->paginate(9)` | `Method Illuminate\Database\Eloquent\Collection::links does not exist.` |
| `organizer()` without `'user_id'` | `Attempt to read property "name" on null`, because Laravel looked for an `organizer_id` column |
| Calling the method with brackets: `$event->club()->name` | `Undefined property: Illuminate\Database\Eloquent\Relations\BelongsTo::$name`. Without brackets you get the club; with brackets you get the relationship query |
| Seeding the same slug twice | `SQLSTATE[23000]: Integrity constraint violation: 1062 Duplicate entry 'robotics-club' for key 'clubs.clubs_slug_unique'` |

## Questions students might ask

1. **Why not create the tables in phpMyAdmin?**
   Then every student, and every server, would have to repeat the same clicks exactly. A migration is code: it's committed with the project, and `php artisan migrate` builds the same tables everywhere.

2. **What's the difference between `$event->club` and `$event->club()`?**
   `$event->club` runs the query and gives you the `Club` object. `$event->club()` gives you the relationship itself, which you can add to before running it, like `$club->events()->where(...)`.

3. **Why `user_id` and not `organizer_id`?**
   It matches the data model in the project brief, and it's the column name Laravel expects for "belongs to a user". We keep the readable method name `organizer()` and tell Laravel the column.

4. **Do the factories run on the real website?**
   No. Factories and seeders only run when we call them: from `db:seed`, `migrate:fresh --seed`, Tinker, or tests.

5. **Why are there exactly 3 queries, however many events are on the page?**
   One counts all events (so pagination knows how many pages there are), one fetches this page's 9 events, and one fetches their clubs thanks to `with('club')`.

## Exercise

Show each club's description on its event cards, in small grey text under the club badge. Then change the page size to 6, run `php artisan migrate:fresh --seed`, and check that there are now 4 pages. Bonus: in Tinker, find out how many events the Music Club has, using the `events` relationship.
