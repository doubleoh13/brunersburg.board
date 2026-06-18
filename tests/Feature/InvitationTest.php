<?php

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Password;

/**
 * Issue an invite token for the given user from the dedicated invites broker.
 */
function inviteToken(User $user): string
{
    return Password::broker('invites')->createToken($user);
}

test('the set-password screen renders with the invite token', function () {
    $user = User::factory()->create();
    $token = inviteToken($user);

    $this->get('/set-password/'.$token.'?email='.urlencode($user->email))
        ->assertOk()
        ->assertSee('Set a password');
});

test('an invited member can set their password and sign in', function () {
    $user = User::factory()->create();
    $token = inviteToken($user);

    $this->post('/set-password', [
        'token' => $token,
        'email' => $user->email,
        'password' => 'chosen-password-123',
        'password_confirmation' => 'chosen-password-123',
    ])->assertRedirect(route('login'))->assertSessionHas('status');

    expect(Auth::validate(['email' => $user->email, 'password' => 'chosen-password-123']))->toBeTrue();
});

test('an invalid invite token is rejected', function () {
    $user = User::factory()->create();

    $this->from('/set-password/bad-token')
        ->post('/set-password', [
            'token' => 'bad-token',
            'email' => $user->email,
            'password' => 'chosen-password-123',
            'password_confirmation' => 'chosen-password-123',
        ])->assertSessionHasErrors('email');
});

test('an invite is still valid well past the 60 minute reset window', function () {
    $user = User::factory()->create();
    $token = inviteToken($user);

    // Past the password-reset window (60 min) but inside the 48 hour invite window.
    $this->travel(90)->minutes();

    $this->post('/set-password', [
        'token' => $token,
        'email' => $user->email,
        'password' => 'chosen-password-123',
        'password_confirmation' => 'chosen-password-123',
    ])->assertRedirect(route('login'));

    expect(Auth::validate(['email' => $user->email, 'password' => 'chosen-password-123']))->toBeTrue();
});

test('an invite expires after 48 hours', function () {
    $user = User::factory()->create();
    $token = inviteToken($user);

    $this->travel(49)->hours();

    $this->from('/set-password/'.$token)
        ->post('/set-password', [
            'token' => $token,
            'email' => $user->email,
            'password' => 'chosen-password-123',
            'password_confirmation' => 'chosen-password-123',
        ])->assertSessionHasErrors('email');

    expect(Auth::validate(['email' => $user->email, 'password' => 'chosen-password-123']))->toBeFalse();
});
