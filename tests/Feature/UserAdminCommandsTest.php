<?php

use App\Models\User;
use Illuminate\Support\Facades\Auth;

test('user:create creates a user and the credentials authenticate', function () {
    $this->artisan('user:create', ['name' => 'Casey', 'email' => 'casey@example.com'])
        ->expectsQuestion('Password', 'secret123')
        ->assertSuccessful();

    $this->assertDatabaseHas('users', ['name' => 'Casey', 'email' => 'casey@example.com']);
    expect(Auth::validate(['email' => 'casey@example.com', 'password' => 'secret123']))->toBeTrue();
});

test('user:create prompts for every field when no arguments are given', function () {
    $this->artisan('user:create')
        ->expectsQuestion('Name', 'Riley')
        ->expectsQuestion('Email', 'riley@example.com')
        ->expectsQuestion('Password', 'secret123')
        ->assertSuccessful();

    $this->assertDatabaseHas('users', ['email' => 'riley@example.com']);
});

test('user:create rejects a duplicate email', function () {
    User::factory()->create(['email' => 'taken@example.com']);

    $this->artisan('user:create', ['name' => 'Dupe', 'email' => 'taken@example.com'])
        ->expectsQuestion('Password', 'secret123')
        ->assertFailed();

    expect(User::query()->where('email', 'taken@example.com')->count())->toBe(1);
});

test('user:create rejects a password shorter than eight characters', function () {
    $this->artisan('user:create', ['name' => 'Shorty', 'email' => 'shorty@example.com'])
        ->expectsQuestion('Password', 'short')
        ->assertFailed();

    $this->assertDatabaseMissing('users', ['email' => 'shorty@example.com']);
});

test('user:password updates an existing user password', function () {
    $user = User::factory()->create(['email' => 'change@example.com']);

    $this->artisan('user:password', ['email' => 'change@example.com'])
        ->expectsQuestion('New password', 'brandnew123')
        ->assertSuccessful();

    expect(Auth::validate(['email' => 'change@example.com', 'password' => 'brandnew123']))->toBeTrue();
    expect($user->fresh()->password)->not->toBe($user->password);
});

test('user:password fails for an unknown email', function () {
    $this->artisan('user:password', ['email' => 'ghost@example.com'])
        ->assertFailed();
});

test('user:list shows existing users', function () {
    User::factory()->create(['name' => 'Visible', 'email' => 'visible@example.com']);

    $this->artisan('user:list')
        ->expectsOutputToContain('visible@example.com')
        ->assertSuccessful();
});
