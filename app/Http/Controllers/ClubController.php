<?php

namespace App\Http\Controllers;

use App\Http\Requests\ClubRequest;
use App\Models\Club;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ClubController extends Controller
{
    public function index(): View
    {
        // withCount('events') adds an events_count to each club, counted in the same query.
        $clubs = Club::withCount('events')
            ->orderBy('name')
            ->paginate(10);

        return view('clubs.index', ['clubs' => $clubs]);
    }

    public function create(): View
    {
        // ClubPolicy::create() allows admins only. Everyone else gets 403 Forbidden.
        Gate::authorize('create', Club::class);

        return view('clubs.create');
    }

    public function store(ClubRequest $request): RedirectResponse
    {
        // validated() includes the slug, made from the name in ClubRequest.
        $club = Club::create($request->validated());

        return redirect()
            ->route('clubs.show', $club)
            ->with('success', 'Club created.');
    }

    public function show(Club $club): View
    {
        return view('clubs.show', [
            'club' => $club,
            'events' => $club->events()->orderBy('starts_at')->get(),
        ]);
    }

    public function edit(Club $club): View
    {
        Gate::authorize('update', $club);

        return view('clubs.edit', ['club' => $club]);
    }

    public function update(ClubRequest $request, Club $club): RedirectResponse
    {
        // A new name gets a new slug, so the club's URL changes too.
        $club->update($request->validated());

        return redirect()
            ->route('clubs.show', $club)
            ->with('success', 'Club updated.');
    }

    public function destroy(Club $club): RedirectResponse
    {
        Gate::authorize('delete', $club);

        // The events table uses cascadeOnDelete(), so the club's events are deleted with it.
        $club->delete();

        return redirect()
            ->route('clubs.index')
            ->with('success', 'Club deleted.');
    }
}
