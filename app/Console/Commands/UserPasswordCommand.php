<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

#[Signature('user:password {email? : The email of the user to update}')]
#[Description('Reset a board user\'s password.')]
class UserPasswordCommand extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $email = $this->argument('email') ?? text('Email', required: true);

        $user = User::query()->where('email', $email)->first();

        if ($user === null) {
            $this->components->error("No user found with email [{$email}].");

            return self::FAILURE;
        }

        $newPassword = password('New password', required: true);

        $validator = Validator::make(
            ['password' => $newPassword],
            ['password' => ['required', 'string', 'min:8']],
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->components->error($error);
            }

            return self::FAILURE;
        }

        $user->update(['password' => $newPassword]);

        $this->components->info("Password updated for [{$user->name} <{$user->email}>].");

        return self::SUCCESS;
    }
}
