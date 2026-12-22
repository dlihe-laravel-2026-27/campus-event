<?php

use App\Models\Event;
use App\Models\User;

test('login is blocked after 5 attempts for the same email', function () {
    $user = User::factory()->create();

    // 5 wrong passwords are allowed (each gets the normal "do not match" message)...
    for ($i = 1; $i <= 5; $i++) {
        $this->from('/login')->post('/login', ['email' => $user->email, 'password' => 'wrong']);
    }

    // ...the 6th is refused, even with the right password.
    $this->from('/login')
        ->post('/login', ['email' => $user->email, 'password' => 'password'])
        ->assertRedirect('/login')
        ->assertSessionHasErrors(['email' => 'Too many login attempts. Please wait a minute and try again.']);
    $this->assertGuest();
});

test('another user on the same network can still log in', function () {
    $user = User::factory()->create();
    $classmate = User::factory()->create();

    // All requests in a test come from the same IP address, like a computer lab.
    for ($i = 1; $i <= 6; $i++) {
        $this->post('/login', ['email' => $user->email, 'password' => 'wrong']);
    }

    // The classmate has their own counter, because the limit is per email and IP.
    $this->post('/login', ['email' => $classmate->email, 'password' => 'password'])
        ->assertRedirect('/events');
    $this->assertAuthenticatedAs($classmate);
});

test('registration is blocked after 30 attempts from one network', function () {
    // Incomplete forms still count, and they don't log anyone in.
    for ($i = 1; $i <= 30; $i++) {
        $this->post('/register', ['name' => 'Bot', 'email' => "bot{$i}@example.com"])
            ->assertSessionHasErrors('password');
    }

    $this->post('/register', [
        'name' => 'Bot',
        'email' => 'bot31@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ])->assertSessionHasErrors(['email' => 'Too many new accounts from your network. Please wait a minute and try again.']);

    $this->assertDatabaseMissing('users', ['email' => 'bot31@example.com']);
});

test('the API allows 60 requests a minute', function () {
    Event::factory()->create();

    // Every answer says how many requests are left.
    $this->getJson('/api/events')
        ->assertOk()
        ->assertHeader('X-RateLimit-Limit', 60)
        ->assertHeader('X-RateLimit-Remaining', 59);

    for ($i = 2; $i <= 60; $i++) {
        $this->getJson('/api/events')->assertOk();
    }

    $this->getJson('/api/events')
        ->assertStatus(429) // Too Many Requests
        ->assertJsonPath('message', 'Too Many Attempts.');
});

test('the limits start again after a minute', function () {
    for ($i = 1; $i <= 61; $i++) {
        $response = $this->getJson('/api/events');
    }
    $response->assertStatus(429);

    // travel() moves the test's clock forward.
    $this->travel(61)->seconds();

    $this->getJson('/api/events')->assertOk();
});
