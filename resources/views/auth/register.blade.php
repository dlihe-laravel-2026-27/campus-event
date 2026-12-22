<x-layout title="Register | Campus Events">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="card">
                <div class="card-body">
                    <h1 class="h3 mb-4">Create an account</h1>

                    <form action="{{ route('register') }}" method="POST">
                        @csrf

                        <x-input name="name" label="Name" required autofocus />
                        <x-input name="email" label="Email" type="email" required />
                        {{-- Laravel never refills passwords with old(), so these start empty after an error. --}}
                        <x-input name="password" label="Password" type="password" required />
                        <x-input name="password_confirmation" label="Confirm password" type="password" required />

                        <button type="submit" class="btn btn-primary w-100">Register</button>
                    </form>

                    <p class="text-center mt-3 mb-0">
                        Already have an account? <a href="{{ route('login') }}">Log in</a>
                    </p>
                </div>
            </div>
        </div>
    </div>
</x-layout>
