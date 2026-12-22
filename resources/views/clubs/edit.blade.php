<x-layout title="Edit club | Campus Events">
    <h1 class="mb-4">Edit club</h1>

    <div class="row">
        <div class="col-md-8">
            <div class="card">
                <div class="card-body">
                    <form action="{{ route('clubs.update', $club) }}" method="POST">
                        @csrf
                        @method('PUT')

                        <x-input name="name" label="Name" :value="$club->name" required />
                        {{-- The slug is made from the name, so its errors are shown under the name. --}}
                        @error('slug')
                            <div class="alert alert-danger py-2">{{ $message }}</div>
                        @enderror

                        <div class="mb-3">
                            <label for="description" class="form-label">Description (optional)</label>
                            <textarea id="description" name="description" rows="3"
                                      class="form-control @error('description') is-invalid @enderror">{{ old('description', $club->description) }}</textarea>
                            @error('description')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <button type="submit" class="btn btn-primary">Save changes</button>
                        <a href="{{ route('clubs.show', $club) }}" class="btn btn-link">Cancel</a>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-layout>
