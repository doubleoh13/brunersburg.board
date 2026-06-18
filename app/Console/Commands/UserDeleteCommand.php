<?php

namespace App\Console\Commands;

use App\Models\Post;
use App\Models\Thread;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

use function Laravel\Prompts\confirm;
use function Laravel\Prompts\text;

#[Signature('user:delete
    {email? : The email of the user to delete}
    {--force : Skip the confirmation prompt}')]
#[Description('Delete a board user along with their threads, posts, and reactions.')]
class UserDeleteCommand extends Command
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

        if (User::query()->count() === 1) {
            $this->components->error('Refusing to delete the only remaining user — this would lock everyone out.');

            return self::FAILURE;
        }

        $threadCount = Thread::query()->where('user_id', $user->id)->count();
        $postCount = Post::query()->where('user_id', $user->id)->count();

        $this->components->warn("Deleting [{$user->name} <{$user->email}>] will also remove {$threadCount} thread(s), {$postCount} post(s), and all of their reactions.");

        if (! $this->option('force') && ! confirm('Permanently delete this user?', default: false)) {
            $this->components->info('Aborted. No changes made.');

            return self::SUCCESS;
        }

        $user->delete();

        $this->components->info("Deleted user [{$user->name} <{$user->email}>].");

        return self::SUCCESS;
    }
}
