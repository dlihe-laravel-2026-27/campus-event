<x-layout title="Log in | Campus Events">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="card">
                <div class="card-body">
                    <h1 class="h3 mb-4">Log in</h1>

                    <form action="{{ route('login') }}" method="POST">
                        @csrf

                        <x-input name="email" label="Email" type="email" required autofocus />
                        <x-input name="password" label="Password" type="password" required />

                        <div class="form-check mb-3">
                            <input type="checkbox" id="remember" name="remember" value="1" class="form-check-input">
                            <label for="remember" class="form-check-label">Remember me</label>
                        </div>

                        <button type="submit" class="btn btn-primary w-100">Log in</button>
                    </form>

                    <p class="text-center mt-3 mb-0">
                        New here? <a href="{{ route('register') }}">Create an account</a>
                    </p>
                </div>
            </div>
        </div>
    </div>
</x-layout>
