<?php

namespace App\Policies;

use App\Models\Thread;
use App\Models\User;

class ThreadPolicy
{
    /**
     * Any member may view a public thread; only its participants may view a
     * private conversation.
     */
    public function view(User $user, Thread $thread): bool
    {
        if (! $thread->isPrivate()) {
            return true;
        }

        return $thread->participants()->whereKey($user->id)->exists();
    }

    /**
     * Replying follows viewing: if you can open the thread, you can post in it.
     */
    public function reply(User $user, Thread $thread): bool
    {
        return $this->view($user, $thread);
    }

    /**
     * Only the author may delete their thread.
     */
    public function delete(User $user, Thread $thread): bool
    {
        return $user->id === $thread->user_id;
    }
}
