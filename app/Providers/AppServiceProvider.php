<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Laravel's pagination links use Tailwind by default. We use Bootstrap.
        Paginator::useBootstrapFive();

        // Named rate limiters, used in the routes as throttle:login, throttle:register and throttle:api.
        // by() decides who shares a counter. Every request with the same "by" value counts
        // towards the same limit.

        // 5 login attempts per minute for each email address from each IP address.
        // Counting by IP alone would make a whole computer lab share 5 attempts, because
        // a campus network often reaches the internet through one IP address.
        RateLimiter::for('login', function (Request $request) {
            return Limit::perMinute(5)
                ->by(strtolower((string) $request->input('email')).'|'.$request->ip())
                ->response(function () {
                    return back()
                        ->withErrors(['email' => 'Too many login attempts. Please wait a minute and try again.'])
                        ->onlyInput('email');
                });
        });

        // 30 new accounts per minute from one IP address: enough for a class registering
        // together, but it slows down a script creating fake accounts.
        RateLimiter::for('register', function (Request $request) {
            return Limit::perMinute(30)
                ->by($request->ip())
                ->response(function () {
                    return back()
                        ->withErrors(['email' => 'Too many new accounts from your network. Please wait a minute and try again.'])
                        ->onlyInput('name', 'email');
                });
        });

        // 60 API requests per minute from one IP address. API clients get the normal
        // 429 Too Many Requests answer, as JSON.
        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(60)->by($request->ip());
        });
    }
}
