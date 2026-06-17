<?php

namespace App\Policies;

use App\Models\Post;
use App\Models\User;

class PostPolicy
{
    /**
     * A post is visible when the member can open its thread and the post is
     * either public, their own, or one they were named in.
     */
    public function view(User $user, Post $post): bool
    {
        if (! $user->can('view', $post->thread)) {
            return false;
        }

        if (! $post->isRestricted()) {
            return true;
        }

        return $user->id === $post->user_id
            || $post->audience()->whereKey($user->id)->exists();
    }

    /**
     * Only the author may edit their post.
     */
    public function update(User $user, Post $post): bool
    {
        return $user->id === $post->user_id;
    }

    /**
     * The author may delete their post, but not the opening post of a thread
     * (deleting the whole thread is the way to remove that).
     */
    public function delete(User $user, Post $post): bool
    {
        return $user->id === $post->user_id && ! $post->isOpeningPost();
    }
}
