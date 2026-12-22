<x-layout title="Your profile | Campus Events">
    <h1 class="mb-4">Your profile</h1>

    <div class="row">
        <div class="col-md-6 mb-4">
            <div class="card h-100">
                <div class="card-body">
                    <h2 class="h5 card-title">Your details</h2>
                    {{-- ucfirst() turns "student" into "Student". The role is shown, never edited here. --}}
                    <p class="text-muted">Role: <span class="badge text-bg-warning">{{ ucfirst($user->role) }}</span></p>

                    <form action="{{ route('profile.update') }}" method="POST">
                        @csrf
                        @method('PUT')

                        <x-input name="name" label="Name" :value="$user->name" required />
                        <x-input name="email" label="Email" type="email" :value="$user->email" required />

                        <button type="submit" class="btn btn-primary">Save details</button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-md-6 mb-4">
            <div class="card h-100">
                <div class="card-body">
                    <h2 class="h5 card-title">Change password</h2>

                    <form action="{{ route('profile.password') }}" method="POST">
                        @csrf
                        @method('PUT')

                        {{-- autocomplete tells the browser's password manager which password is which. --}}
                        <x-input name="current_password" label="Current password" type="password" autocomplete="current-password" required />
                        <x-input name="password" label="New password (at least 8 characters)" type="password" autocomplete="new-password" required />
                        <x-input name="password_confirmation" label="Confirm new password" type="password" autocomplete="new-password" required />

                        <button type="submit" class="btn btn-primary">Change password</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-layout>
