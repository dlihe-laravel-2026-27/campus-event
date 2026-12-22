<x-layout title="Clubs | Campus Events">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="mb-0">Clubs</h1>
        @can('create', App\Models\Club::class)
            <a href="{{ route('clubs.create') }}" class="btn btn-primary">Create club</a>
        @endcan
    </div>

    <table class="table table-striped align-middle">
        <thead>
            <tr>
                <th>Name</th>
                <th>Description</th>
                <th class="text-end">Events</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($clubs as $club)
                <tr>
                    <td><a href="{{ route('clubs.show', $club) }}">{{ $club->name }}</a></td>
                    <td class="text-muted">{{ $club->description }}</td>
                    {{-- events_count comes from withCount('events') in the controller. --}}
                    <td class="text-end">{{ $club->events_count }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="3" class="text-center text-muted">There are no clubs yet.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    {{ $clubs->links() }}
</x-layout>
