<x-layout :title="$club->name . ' | Campus Events'">
    <a href="{{ route('clubs.index') }}" class="btn btn-link px-0 mb-3">&larr; All clubs</a>

    <div class="row">
        <div class="col-md-8">
            <div class="card mb-4">
                <div class="card-body">
                    <h1 class="card-title h3">{{ $club->name }}</h1>
                    {{-- ?: shows the text on the right when the description is empty or null. --}}
                    <p class="card-text">{{ $club->description ?: 'No description yet.' }}</p>

                    @can('update', $club)
                        <div class="d-flex gap-2">
                            <a href="{{ route('clubs.edit', $club) }}" class="btn btn-primary">Edit</a>

                            <form action="{{ route('clubs.destroy', $club) }}" method="POST"
                                  onsubmit="return confirm('Delete this club and its {{ $events->count() }} event(s)? This cannot be undone.')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-outline-danger">Delete</button>
                            </form>
                        </div>
                    @endcan
                </div>
            </div>

            <h2 class="h4">Events by this club</h2>

            {{-- list-group is a Bootstrap list with a border around each item. --}}
            <div class="list-group">
                @forelse ($events as $event)
                    <a href="{{ route('events.show', $event) }}" class="list-group-item list-group-item-action">
                        <strong>{{ $event->title }}</strong>
                        <span class="text-muted">· {{ $event->starts_at->format('D j M Y, g:i A') }}</span>
                    </a>
                @empty
                    <div class="list-group-item text-muted">This club has no events yet.</div>
                @endforelse
            </div>
        </div>
    </div>
</x-layout>
