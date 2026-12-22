<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;

test('a guest is sent to the login page', function () {
    $this->get('/profile')->assertRedirect('/login');
});

test('a user can see their profile', function () {
    $user = User::factory()->create(['name' => 'Sam Student']);

    $this->actingAs($user)
        ->get('/profile')
        ->assertOk()
        ->assertSee('Sam Student')
        ->assertSee($user->email);
});

test('a user can change their name and email', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->put('/profile', ['name' => 'New Name', 'email' => 'new@example.com'])
        ->assertRedirect('/profile')
        ->assertSessionHas('success');

    $user->refresh();
    expect($user->name)->toBe('New Name');
    expect($user->email)->toBe('new@example.com');
});

test('a user can save without changing their own email', function () {
    $user = User::factory()->create(['email' => 'same@example.com']);

    $this->actingAs($user)
        ->put('/profile', ['name' => 'Only the name changed', 'email' => 'same@example.com'])
        ->assertSessionHasNoErrors();
});

test('a user cannot take another user\'s email', function () {
    User::factory()->create(['email' => 'taken@example.com']);
    $user = User::factory()->create();

    $this->actingAs($user)
        ->put('/profile', ['name' => $user->name, 'email' => 'taken@example.com'])
        ->assertSessionHasErrors('email');
});

test('a user cannot make themselves an admin', function () {
    $user = User::factory()->create();

    // Someone adds role=admin to the form in their browser's developer tools.
    $this->actingAs($user)
        ->put('/profile', ['name' => $user->name, 'email' => $user->email, 'role' => 'admin']);

    expect($user->fresh()->role)->toBe('student');
});

test('the password changes only with the right current password', function () {
    $user = User::factory()->create(); // the factory's password is "password"

    $this->actingAs($user)
        ->put('/profile/password', [
            'current_password' => 'wrong-password',
            'password' => 'new-password-123',
            'password_confirmation' => 'new-password-123',
        ])
        ->assertSessionHasErrors('current_password');
    expect(Hash::check('password', $user->fresh()->password))->toBeTrue();

    $this->actingAs($user)
        ->put('/profile/password', [
            'current_password' => 'password',
            'password' => 'new-password-123',
            'password_confirmation' => 'new-password-123',
        ])
        ->assertSessionHasNoErrors()
        ->assertSessionHas('success');
    expect(Hash::check('new-password-123', $user->fresh()->password))->toBeTrue();
});
