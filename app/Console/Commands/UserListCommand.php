<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('user:list')]
#[Description('List all board users.')]
class UserListCommand extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $users = User::query()->orderBy('name')->get(['id', 'name', 'email', 'created_at']);

        if ($users->isEmpty()) {
            $this->components->warn('No users found.');

            return self::SUCCESS;
        }

        $this->table(
            ['ID', 'Name', 'Email', 'Created'],
            $users->map(fn (User $user): array => [
                $user->id,
                $user->name,
                $user->email,
                $user->created_at?->toDayDateTimeString(),
            ])->all(),
        );

        return self::SUCCESS;
    }
}
