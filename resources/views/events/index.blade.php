<x-layout title="Events | Campus Events">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="mb-0">Upcoming events</h1>
        {{-- @can asks EventPolicy::create(). Guests and students don't see the button. --}}
        @can('create', App\Models\Event::class)
            <a href="{{ route('events.create') }}" class="btn btn-primary">Create event</a>
        @endcan
    </div>

    <div class="row">
        {{-- @forelse is a foreach with an @empty part for when the list has nothing in it. --}}
        @forelse ($events as $event)
            <div class="col-md-4 mb-4">
                <div class="card h-100">
                    @if ($event->poster_path)
                        <img src="{{ asset('storage/' . $event->poster_path) }}" alt="Poster for {{ $event->title }}" class="card-img-top">
                    @endif
                    <div class="card-body">
                        <span class="badge bg-secondary mb-2">{{ $event->club->name }}</span>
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
                <div class="alert alert-info">There are no upcoming events yet. Check back soon!</div>
            </div>
        @endforelse
    </div>

    {{-- Prints the page links (1, 2, 3, Next). Bootstrap-styled thanks to AppServiceProvider. --}}
    {{ $events->links() }}
</x-layout>
