<x-layout title="Create event | Campus Events">
    <h1 class="mb-4">Create event</h1>

    <div class="row">
        <div class="col-md-8">
            <div class="card">
                <div class="card-body">
                    {{-- enctype="multipart/form-data" is needed to send a file. Without it, only the file's name is sent. --}}
                    <form action="{{ route('events.store') }}" method="POST" enctype="multipart/form-data">
                        {{-- A hidden security token. Laravel rejects any POST form without it (error 419). --}}
                        @csrf

                        <div class="mb-3">
                            <label for="club_id" class="form-label">Club</label>
                            <select id="club_id" name="club_id" class="form-select @error('club_id') is-invalid @enderror" required>
                                <option value="">Choose a club</option>
                                @foreach ($clubs as $club)
                                    {{-- @selected keeps the club chosen when the form comes back with errors. --}}
                                    <option value="{{ $club->id }}" @selected(old('club_id') == $club->id)>{{ $club->name }}</option>
                                @endforeach
                            </select>
                            @error('club_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <x-input name="title" label="Title" required />

                        <div class="mb-3">
                            <label for="description" class="form-label">Description</label>
                            <textarea id="description" name="description" rows="4"
                                      class="form-control @error('description') is-invalid @enderror" required>{{ old('description') }}</textarea>
                            @error('description')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <x-input name="venue" label="Venue" required />
                        <x-input name="starts_at" label="Starts at" type="datetime-local" required />
                        <x-input name="capacity" label="Capacity" type="number" min="1" placeholder="Leave empty for unlimited" />
                        {{-- accept="image/*" only filters the file picker. The server still checks the file. --}}
                        <x-input name="poster" label="Poster (optional, image up to 2 MB)" type="file" accept="image/*" />

                        <button type="submit" class="btn btn-primary">Save event</button>
                        <a href="{{ route('events.index') }}" class="btn btn-link">Cancel</a>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-layout>
