<?php

use App\Models\User;
use App\Notifications\AccountInvitation;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Notification;

test('user:create invites a user with a magic link by default', function () {
    Notification::fake();

    $this->artisan('user:create', ['name' => 'Casey', 'email' => 'casey@example.com'])
        ->expectsOutputToContain('/set-password/')
        ->assertSuccessful();

    $this->assertDatabaseHas('users', ['name' => 'Casey', 'email' => 'casey@example.com']);

    $user = User::query()->where('email', 'casey@example.com')->first();
    Notification::assertSentTo($user, AccountInvitation::class);
});

test('user:create does not prompt for a password when inviting', function () {
    Notification::fake();

    $this->artisan('user:create')
        ->expectsQuestion('Name', 'Riley')
        ->expectsQuestion('Email', 'riley@example.com')
        ->assertSuccessful();

    $this->assertDatabaseHas('users', ['email' => 'riley@example.com']);
});

test('an invited user can set their password through the magic link', function () {
    Notification::fake();

    $this->artisan('user:create', ['name' => 'Pat', 'email' => 'pat@example.com'])
        ->assertSuccessful();

    $user = User::query()->where('email', 'pat@example.com')->first();

    Notification::assertSentTo($user, AccountInvitation::class, function ($notification) use ($user) {
        $this->post('/set-password', [
            'token' => $notification->token,
            'email' => $user->email,
            'password' => 'chosen-password-123',
            'password_confirmation' => 'chosen-password-123',
        ])->assertRedirect(route('login'));

        return true;
    });

    expect(Auth::validate(['email' => 'pat@example.com', 'password' => 'chosen-password-123']))->toBeTrue();
});

test('user:create --password sets a password directly and the credentials authenticate', function () {
    $this->artisan('user:create', ['name' => 'Casey', 'email' => 'casey@example.com', '--password' => true])
        ->expectsQuestion('Password', 'secret123')
        ->assertSuccessful();

    expect(Auth::validate(['email' => 'casey@example.com', 'password' => 'secret123']))->toBeTrue();
});

test('user:create rejects a duplicate email', function () {
    User::factory()->create(['email' => 'taken@example.com']);

    $this->artisan('user:create', ['name' => 'Dupe', 'email' => 'taken@example.com'])
        ->assertFailed();

    expect(User::query()->where('email', 'taken@example.com')->count())->toBe(1);
});

test('user:create --password rejects a password shorter than eight characters', function () {
    $this->artisan('user:create', ['name' => 'Shorty', 'email' => 'shorty@example.com', '--password' => true])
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
