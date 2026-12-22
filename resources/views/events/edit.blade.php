<x-layout title="Edit event | Campus Events">
    <h1 class="mb-4">Edit event</h1>

    <div class="row">
        <div class="col-md-8">
            <div class="card">
                <div class="card-body">
                    {{-- enctype="multipart/form-data" is needed to send a file. Without it, only the file's name is sent. --}}
                    <form action="{{ route('events.update', $event) }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        {{-- HTML forms can only send GET or POST. This hidden field tells Laravel to treat it as PUT. --}}
                        @method('PUT')

                        <div class="mb-3">
                            <label for="club_id" class="form-label">Club</label>
                            <select id="club_id" name="club_id" class="form-select @error('club_id') is-invalid @enderror" required>
                                @foreach ($clubs as $club)
                                    {{-- old() first, so a choice the user just made wins over the saved club. --}}
                                    <option value="{{ $club->id }}" @selected(old('club_id', $event->club_id) == $club->id)>{{ $club->name }}</option>
                                @endforeach
                            </select>
                            @error('club_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <x-input name="title" label="Title" :value="$event->title" required />

                        <div class="mb-3">
                            <label for="description" class="form-label">Description</label>
                            <textarea id="description" name="description" rows="4"
                                      class="form-control @error('description') is-invalid @enderror" required>{{ old('description', $event->description) }}</textarea>
                            @error('description')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <x-input name="venue" label="Venue" :value="$event->venue" required />
                        {{-- A datetime-local input needs the date in exactly this shape: 2027-01-15T10:00 --}}
                        <x-input name="starts_at" label="Starts at" type="datetime-local" :value="$event->starts_at->format('Y-m-d\TH:i')" required />
                        <x-input name="capacity" label="Capacity" type="number" min="1" :value="$event->capacity" placeholder="Leave empty for unlimited" />

                        @if ($event->poster_path)
                            <div class="mb-2">
                                <p class="form-label mb-1">Current poster</p>
                                <img src="{{ asset('storage/' . $event->poster_path) }}" alt="Poster for {{ $event->title }}" class="img-thumbnail w-25">
                            </div>
                        @endif
                        <x-input name="poster" label="{{ $event->poster_path ? 'Replace poster' : 'Poster' }} (optional, image up to 2 MB)" type="file" accept="image/*" />

                        <button type="submit" class="btn btn-primary">Save changes</button>
                        <a href="{{ route('events.show', $event) }}" class="btn btn-link">Cancel</a>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-layout>
