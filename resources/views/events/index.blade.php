<x-layout title="Events | Campus Events">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="mb-0">Upcoming events</h1>
        {{-- @can asks EventPolicy::create(). Guests and students don't see the button. --}}
        @can('create', App\Models\Event::class)
            <a href="{{ route('events.create') }}" class="btn btn-primary">Create event</a>
        @endcan
    </div>

    {{-- method="GET" puts the choices in the URL, so a filtered list can be bookmarked or shared.
         No @csrf: GET forms only read data, they never change it. --}}
    <form action="{{ route('events.index') }}" method="GET" class="row g-2 align-items-end mb-4">
        <div class="col-md-4">
            <label for="club" class="form-label">Club</label>
            <select id="club" name="club" class="form-select @error('club') is-invalid @enderror">
                <option value="">All clubs</option>
                @foreach ($clubs as $club)
                    {{-- request('club') is the value in the URL, so the chosen club stays selected. --}}
                    <option value="{{ $club->id }}" @selected(request('club') == $club->id)>{{ $club->name }}</option>
                @endforeach
            </select>
            @error('club')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="col-md-3">
            <label for="date" class="form-label">Date</label>
            <input type="date" id="date" name="date" value="{{ request('date') }}"
                   class="form-control @error('date') is-invalid @enderror">
            @error('date')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="col-auto">
            <button type="submit" class="btn btn-primary">Filter</button>
            {{-- Only show Clear when a filter is in use. --}}
            @if (request()->filled('club') || request()->filled('date'))
                <a href="{{ route('events.index') }}" class="btn btn-outline-secondary">Clear</a>
            @endif
        </div>
    </form>

    <div class="row">
        {{-- @forelse is a foreach with an @empty part for when the list has nothing in it. --}}
        @forelse ($events as $event)
            <div class="col-md-4 mb-4">
                <div class="card h-100">
                    @if ($event->poster_path)
                        <img src="{{ asset('storage/' . $event->poster_path) }}" alt="Poster for {{ $event->title }}" class="card-img-top">
                    @endif
                    <div class="card-body">
                        <span class="badge text-bg-warning mb-2">{{ $event->club->name }}</span>
                        <h5 class="card-title">
                            <a href="{{ route('events.show', $event) }}">{{ $event->title }}</a>
                        </h5>
                        {{-- starts_at is a date object (see the cast in the Event model), so we can format it. --}}
                        <p class="card-text mb-1"><strong>When:</strong> {{ $event->starts_at->format('D j M Y, g:i A') }}</p>
                        <p class="card-text mb-1"><strong>Where:</strong> {{ $event->venue }}</p>
                        {{-- attendees_count comes from withCount('attendees') in the controller. --}}
                        <p class="card-text">
                            <strong>Registered:</strong>
                            @if ($event->capacity)
                                {{ $event->attendees_count }} / {{ $event->capacity }}
                            @else
                                {{ $event->attendees_count }} (no limit)
                            @endif
                        </p>
                    </div>
                </div>
            </div>
        @empty
            <div class="col">
                @if (request()->filled('club') || request()->filled('date'))
                    <div class="alert alert-info">No events match these filters.</div>
                @else
                    <div class="alert alert-info">There are no upcoming events yet. Check back soon!</div>
                @endif
            </div>
        @endforelse
    </div>

    {{-- Prints the page links (1, 2, 3, Next). Bootstrap-styled thanks to AppServiceProvider. --}}
    {{ $events->links() }}
</x-layout>
