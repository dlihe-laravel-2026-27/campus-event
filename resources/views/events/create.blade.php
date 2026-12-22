<x-layout title="Create event | Campus Events">
    <h1 class="mb-4">Create event</h1>

    <div class="row">
        <div class="col-md-8">
            <div class="card">
                <div class="card-body">
                    {{-- A static form for now: it doesn't save anything. M3 makes it work. --}}
                    <form>
                        <x-input name="title" label="Title" required />
                        <x-input name="venue" label="Venue" required />
                        <x-input name="starts_at" label="Starts at" type="datetime-local" required />
                        <x-input name="capacity" label="Capacity" type="number" min="1" placeholder="Leave empty for unlimited" />

                        <button type="submit" class="btn btn-primary" disabled>Save event</button>
                        <a href="{{ route('events.index') }}" class="btn btn-link">Cancel</a>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-layout>
