<x-layout :title="$event->title . ' | Campus Events'">
    <a href="{{ route('events.index') }}" class="btn btn-link px-0 mb-3">&larr; All events</a>

    <div class="row">
        <div class="col-md-8">
            <div class="card">
                <div class="card-body">
                    <span class="badge bg-secondary mb-2">{{ $event->club->name }}</span>
                    <h1 class="card-title h3">{{ $event->title }}</h1>

                    <p class="card-text mb-1"><strong>When:</strong> {{ $event->starts_at->format('D j M Y, g:i A') }}</p>
                    <p class="card-text mb-1"><strong>Where:</strong> {{ $event->venue }}</p>
                    <p class="card-text mb-1"><strong>Places:</strong> {{ $event->capacity ?? 'Unlimited' }}</p>
                    <p class="card-text"><strong>Organizer:</strong> {{ $event->organizer->name }}</p>

                    <p class="card-text">{{ $event->description }}</p>

                    <div class="d-flex gap-2">
                        <a href="{{ route('events.edit', $event) }}" class="btn btn-primary">Edit</a>

                        {{-- A link can only send GET, so deleting needs a small form. --}}
                        <form action="{{ route('events.destroy', $event) }}" method="POST"
                              onsubmit="return confirm('Delete this event? This cannot be undone.')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-outline-danger">Delete</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-layout>
