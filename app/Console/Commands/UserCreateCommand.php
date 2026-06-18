<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Notifications\AccountInvitation;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

#[Signature('user:create
    {name? : The user\'s display name}
    {email? : The user\'s email address}
    {--password : Set a password now instead of emailing a setup link}')]
#[Description('Create a new board user. By default they receive a magic link to set their own password.')]
class UserCreateCommand extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $name = $this->argument('name') ?? text('Name', required: true);
        $email = $this->argument('email') ?? text('Email', required: true);

        $setPasswordNow = (bool) $this->option('password');
        $newPassword = $setPasswordNow ? password('Password', required: true) : null;

        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
        ];

        if ($setPasswordNow) {
            $rules['password'] = ['required', 'string', 'min:8'];
        }

        $validator = Validator::make(
            ['name' => $name, 'email' => $email, 'password' => $newPassword],
            $rules,
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->components->error($error);
            }

            return self::FAILURE;
        }

        $user = User::query()->create([
            'name' => $name,
            'email' => $email,
            // A throwaway password the user never sees; the invite link lets them set their own.
            'password' => $newPassword ?? Str::password(32),
        ]);

        $this->components->info("Created user [{$user->name} <{$user->email}>].");

        if (! $setPasswordNow) {
            $this->sendInvite($user);
        }

        return self::SUCCESS;
    }

    /**
     * Email the user a magic link to set their password, and print it for hand-off.
     */
    private function sendInvite(User $user): void
    {
        $token = Password::broker('invites')->createToken($user);

        rescue(
            fn () => $user->notify(new AccountInvitation($token)),
            report: false,
        );

        $url = route('invite.setup', ['token' => $token, 'email' => $user->email]);

        $this->components->info('Emailed an invite to set their password.');
        $this->components->info("Set-password link: {$url}");
    }
}
