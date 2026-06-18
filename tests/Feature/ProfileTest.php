<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;

test('the profile page is shown to a signed-in member', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get('/profile')
        ->assertOk()
        ->assertSee('Your profile');
});

test('guests cannot view the profile page', function () {
    $this->get('/profile')->assertRedirect(route('login'));
});

test('a member can update their name and email', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->patch('/profile', [
            'name' => 'New Name',
            'email' => 'new@example.com',
        ])
        ->assertRedirect(route('profile.edit'))
        ->assertSessionHas('status');

    $user->refresh();

    expect($user->name)->toBe('New Name');
    expect($user->email)->toBe('new@example.com');
});

test('changing the email clears email verification', function () {
    $user = User::factory()->create();

    expect($user->email_verified_at)->not->toBeNull();

    $this->actingAs($user)->patch('/profile', [
        'name' => $user->name,
        'email' => 'changed@example.com',
    ]);

    expect($user->fresh()->email_verified_at)->toBeNull();
});

test('keeping the same email does not clear verification', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->patch('/profile', [
        'name' => 'Renamed',
        'email' => $user->email,
    ]);

    expect($user->fresh()->email_verified_at)->not->toBeNull();
});

test('the email must be unique to another member', function () {
    $other = User::factory()->create();
    $user = User::factory()->create();

    $this->actingAs($user)
        ->from('/profile')
        ->patch('/profile', [
            'name' => $user->name,
            'email' => $other->email,
        ])
        ->assertRedirect('/profile')
        ->assertSessionHasErrorsIn('updateProfile', ['email']);
});

test('a member can change their password', function () {
    $user = User::factory()->create([
        'password' => Hash::make('current-password'),
    ]);

    $this->actingAs($user)
        ->put('/profile/password', [
            'current_password' => 'current-password',
            'password' => 'brand-new-password',
            'password_confirmation' => 'brand-new-password',
        ])
        ->assertRedirect(route('profile.edit'))
        ->assertSessionHas('status');

    expect(Hash::check('brand-new-password', $user->fresh()->password))->toBeTrue();
});

test('the current password must be correct to change it', function () {
    $user = User::factory()->create([
        'password' => Hash::make('current-password'),
    ]);

    $this->actingAs($user)
        ->from('/profile')
        ->put('/profile/password', [
            'current_password' => 'wrong-password',
            'password' => 'brand-new-password',
            'password_confirmation' => 'brand-new-password',
        ])
        ->assertRedirect('/profile')
        ->assertSessionHasErrorsIn('updatePassword', ['current_password']);

    expect(Hash::check('current-password', $user->fresh()->password))->toBeTrue();
});
