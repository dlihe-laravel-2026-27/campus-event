<x-layout :title="$event->title . ' | Campus Events'">
    <a href="{{ route('events.index') }}" class="btn btn-link px-0 mb-3">&larr; All events</a>

    <div class="row">
        <div class="col-md-8">
            <div class="card">
                @if ($event->poster_path)
                    {{-- asset('storage/...') works because `php artisan storage:link` links public/storage
                         to storage/app/public, where the poster was saved. --}}
                    <img src="{{ asset('storage/' . $event->poster_path) }}" alt="Poster for {{ $event->title }}" class="card-img-top">
                @endif
                <div class="card-body">
                    <span class="badge text-bg-warning mb-2">{{ $event->club->name }}</span>
                    <h1 class="card-title h3">{{ $event->title }}</h1>

                    <p class="card-text mb-1"><strong>When:</strong> {{ $event->starts_at->format('D j M Y, g:i A') }}</p>
                    <p class="card-text mb-1"><strong>Where:</strong> {{ $event->venue }}</p>
                    <p class="card-text mb-1">
                        <strong>Registered:</strong>
                        {{-- attendees_count comes from loadCount('attendees') in the controller. --}}
                        @if ($event->capacity)
                            {{ $event->attendees_count }} / {{ $event->capacity }}
                            @if ($event->attendees_count >= $event->capacity)
                                <span class="badge bg-danger">Full</span>
                            @endif
                        @else
                            {{ $event->attendees_count }} (no limit)
                        @endif
                    </p>
                    <p class="card-text"><strong>Organizer:</strong> {{ $event->organizer->name }}</p>

                    <p class="card-text">{{ $event->description }}</p>

                    <div class="mb-3">
                        {{-- @guest shows its content only to visitors who are not logged in. --}}
                        @guest
                            <a href="{{ route('login') }}" class="btn btn-success">Log in to register</a>
                        @else
                            @if ($isRegistered)
                                <form action="{{ route('registrations.destroy', $event) }}" method="POST">
                                    @csrf
                                    @method('DELETE')
                                    <span class="badge bg-success me-2">You are registered</span>
                                    <button type="submit" class="btn btn-outline-secondary btn-sm">Cancel registration</button>
                                </form>
                            @elseif ($event->capacity && $event->attendees_count >= $event->capacity)
                                <button type="button" class="btn btn-secondary" disabled>Event full</button>
                            @else
                                <form action="{{ route('registrations.store', $event) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="btn btn-success">Register</button>
                                </form>
                            @endif
                        @endguest
                    </div>

                    {{-- Only this event's organizer and admins see these buttons (EventPolicy::update).
                         Hiding them is only for looks: the controller checks again and answers 403. --}}
                    @can('update', $event)
                        <div class="d-flex gap-2 border-top pt-3">
                            <a href="{{ route('events.edit', $event) }}" class="btn btn-primary">Edit</a>

                            {{-- A link can only send GET, so deleting needs a small form. --}}
                            <form action="{{ route('events.destroy', $event) }}" method="POST"
                                  onsubmit="return confirm('Delete this event? This cannot be undone.')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-outline-danger">Delete</button>
                            </form>
                        </div>
                    @endcan
                </div>
            </div>
        </div>
    </div>
</x-layout>
