<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;

test('the root redirects guests to the login page', function () {
    $this->get('/')->assertRedirect(route('login'));
});

test('the root redirects members to the board', function () {
    $this->actingAs(User::factory()->create())
        ->get('/')
        ->assertRedirect(route('board'));
});

test('a signed-in member visiting login is sent to the board, not looped', function () {
    $this->actingAs(User::factory()->create())
        ->get('/login')
        ->assertRedirect('/board');
});

test('the login screen renders', function () {
    $this->get('/login')
        ->assertOk()
        ->assertSee('Sign in');
});

test('a member can sign in with valid credentials', function () {
    $user = User::factory()->create([
        'password' => Hash::make('password'),
    ]);

    $this->post('/login', [
        'email' => $user->email,
        'password' => 'password',
    ])->assertRedirect(route('board'));

    $this->assertAuthenticatedAs($user);
});

test('bad credentials are rejected', function () {
    $user = User::factory()->create([
        'password' => Hash::make('password'),
    ]);

    $this->from('/login')->post('/login', [
        'email' => $user->email,
        'password' => 'wrong-password',
    ])->assertRedirect('/login')->assertSessionHasErrors('email');

    $this->assertGuest();
});

test('an authenticated member can sign out', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post('/logout')
        ->assertRedirect(route('home'));

    $this->assertGuest();
});
