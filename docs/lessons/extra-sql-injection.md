# Extra: SQL injection, and why our app is safe

Since M2 we have queried the database with Eloquent: `Event::where('club_id', $request->input('club'))`. We never wrote an SQL string ourselves. This lesson shows what Eloquent protects us from, and the few places in Laravel where you can still get it wrong.

Every output below is real. It was run in `php artisan tinker` against the seeded database (12 users, 20 events).

## Concepts covered

- **What SQL injection is**: user input that changes the meaning of a query.
- **Parameter binding**: the `?` placeholder, and how Eloquent uses it everywhere.
- **`toSql()`, `getBindings()`, `toRawSql()`**: looking at the SQL Eloquent writes.
- **The danger zone**: `whereRaw`, `orderByRaw`, `selectRaw`, `DB::raw`, `DB::select`, `DB::statement`.
- **Column names and sort order** can't be bound, so use an allow-list.

No new Bootstrap classes, and no app code changes.

## 1. The attack

Imagine a login check written as an SQL string:

```php
$email = $request->input('email');
$users = DB::select("select * from users where email = '$email'");
```

A normal email works. Now someone types this into the email field:

```
nobody@example.com' OR '1'='1
```

PHP pastes it into the string, and the query becomes:

```sql
select * from users where email = 'nobody@example.com' OR '1'='1'
```

The `'` in the input **closed the quotes early**, and the rest became SQL. `'1'='1'` is always true, so:

```
UNSAFE rows: 12 of 12
```

Every user came back. An attacker can use the same trick to read other tables, skip a password check, or change data. That's **SQL injection**: the input stopped being data and became part of the command.

## 2. The fix: parameter binding

```php
$users = DB::select('select * from users where email = ?', [$email]);
```

```
SAFE (?): 0
```

The `?` is a **placeholder**. The SQL and the value travel to the database **separately**, so the database knows that whatever is in the value is only text to compare. The whole input, quotes and all, is searched for as an email address, and nobody has that email.

Think of a form with a box: whatever someone writes in the box stays in the box. It can't rewrite the form's instructions.

## 3. Eloquent does this for you

Our app's code looks like this:

```php
User::where('email', $email)
Event::where('club_id', $request->input('club'))
Event::whereDate('starts_at', $request->input('date'))
```

Ask Eloquent to show its SQL:

```php
$query = User::where('email', "nobody@example.com' OR '1'='1");

$query->toSql();        // select * from "users" where "email" = ?
$query->getBindings();  // ["nobody@example.com' OR '1'='1"]
$query->count();        // 0
```

**Every value goes in as a `?` binding.** That's true for `where`, `whereDate`, `whereIn`, `find`, `create`, `update`, `attach`, route model binding and validation rules like `exists:clubs,id`. That is why none of our milestones needed special code against SQL injection.

`toRawSql()` shows the query with the values filled in, for debugging only:

```
select * from "users" where "email" = 'nobody@example.com'' OR ''1''=''1'
```

See the doubled `''`: the quote in the input is treated as a quote character inside the text, not as the end of the text.

We searched the whole app (`app/`, `routes/`, the seeders) for raw SQL: **there is none**.

## 4. The danger zone: "Raw" methods

Laravel lets you write SQL yourself when Eloquent can't express something. These methods put your string into the query **exactly as written**:

`whereRaw()`, `orWhereRaw()`, `havingRaw()`, `orderByRaw()`, `selectRaw()`, `DB::raw()`, `DB::select()`, `DB::statement()`, `DB::unprepared()`

They are safe **only** with `?` and a bindings array:

```php
$club = '1 OR 1=1'; // from the URL

Event::whereRaw("club_id = $club")->count();       // 20 of 20  (unsafe: input pasted into SQL)
Event::whereRaw('club_id = ?', [$club])->count();  // 0         (safe: input bound)
```

**The rule: never put a variable inside the SQL string of a Raw method. Use `?` and pass the values separately.**

## 5. Column names and sort direction can't be bound

A `?` can only stand for a **value**, never a column name or a keyword. So this common feature needs care: "sort events by the column in `?sort=`".

What Laravel does:

```php
Event::orderBy('title; drop table events')->toSql();
// select * from "events" order by "title; drop table events" asc
```

`orderBy()` wraps the whole text in quotes as **one column name**, so the `drop table` never runs. (MySQL answers "Unknown column" with an error page, and SQLite quietly ignores it.) The direction is checked too:

```php
Event::orderBy('title', 'desc; drop');
// Order direction must be a SortDirection, "asc" or "desc".
```

But the Raw version pastes it straight in:

```php
Event::orderByRaw('title; drop table events')->toSql();
// select * from "events" order by title; drop table events
```

Even with `orderBy()`, the Laravel documentation says: **never let user input choose a column name.** Users could sort by columns you didn't mean to expose, and a mistyped name gives an error page. Use an **allow-list**: a short list of the values you accept, and nothing else.

```php
// In a Form Request:
'sort' => ['nullable', Rule::in(['title', 'starts_at', 'venue'])],

// In the controller:
->orderBy($request->input('sort', 'starts_at'))
```

## Where each piece of our app stands

| Code | Safe? | Why |
|---|---|---|
| `Event::where('club_id', $request->input('club'))` (filter) | Yes | Bound value |
| `whereDate('starts_at', $request->input('date'))` (filter) | Yes | Bound value |
| `Route::resource` with `{event}`, `{club}` (route model binding) | Yes | Laravel binds the id or slug |
| `'exists:clubs,id'`, `Rule::unique(...)` (validation) | Yes | Bound value. The table and column are written by us, not the user |
| `Event::create($data)`, `$event->update($data)` | Yes | Bound values, and `$fillable` limits the columns |
| `orderBy('starts_at')` | Yes | The column name is written by us |

## Common student mistakes

| Mistake | What happens |
|---|---|
| `DB::select("select * from users where email = '$email'")` | Injection. With `x' OR '1'='1`, every row comes back. |
| `whereRaw("title like '%$search%'")` for a search box | Injection. Write it as `where('title', 'like', "%{$search}%")`, or `whereRaw('title like ?', ["%{$search}%"])`. |
| `orderBy($request->input('sort'))` with no allow-list | Users choose any column, and a wrong name gives an error page. Validate with `Rule::in([...])`. |
| `"unique:users,$column"` with `$column` from the request | The user chooses the column in the rule. Table and column names in rules must come from your code. |
| Thinking validation alone protects SQL | `required|string` lets `' OR '1'='1` through: it *is* a string. Binding is the real protection. |
| `{!! $title !!}` because "it's safe in the database" | That's a different attack: XSS, in the browser. Binding protects the database, and `{{ }}` protects the page. You need both. |

## Questions students might ask

**1. If Eloquent is safe, why learn this at all?**
Because one day you'll need `whereRaw` or `DB::select` for something special, or read old code that builds SQL strings. You need to recognise the danger on sight.

**2. Isn't it enough to remove quotes from the input?**
No. Attackers have many tricks: other quote characters, encodings, numbers without quotes (`1 OR 1=1` needs no quote at all). Binding solves it completely. Cleaning input never does.

**3. Does the `integer` rule in our filter make it safe?**
It helps, because `1 OR 1=1` fails `integer`. But the query would be safe even without it, thanks to binding. Validation is for clear error messages, binding is for safety.

**4. Is the API (`/api/events`) safe too?**
Yes. It uses the same Eloquent queries and route model binding, and accepts no other input except `?page=`, which Laravel turns into a number.

**5. How do I check a query I'm unsure about?**
Put `->toSql()` and `->getBindings()` on it in `tinker`. If you see your input inside the SQL text instead of as a `?`, it's unsafe.

## Exercise

Add **Sort by** to the events filter: "Date" (`starts_at`, the default) or "Title" (`title`).

1. Add `'sort' => ['nullable', Rule::in(['starts_at', 'title'])]` to `EventFilterRequest`.
2. In `EventController::index()`, replace `orderBy('starts_at')` with `orderBy($request->input('sort', 'starts_at'))`.
3. Add a dropdown to the filter form.
4. Test it: `/events?sort=title` works, and `/events?sort=password` goes back to the plain list with an error.

Then, in `tinker`, compare `Event::orderBy('title')->toSql()` with `Event::orderByRaw('title')->toSql()`, and explain the difference to your neighbour.
