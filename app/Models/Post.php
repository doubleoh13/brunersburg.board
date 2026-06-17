<?php

namespace App\Models;

use Database\Factories\PostFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['thread_id', 'quoted_post_id', 'user_id', 'body', 'visibility'])]
class Post extends Model
{
    /** @use HasFactory<PostFactory> */
    use HasFactory;

    public const VISIBILITY_PUBLIC = 'public';

    public const VISIBILITY_RESTRICTED = 'restricted';

    /**
     * Clean up attached files when a post is deleted through Eloquent.
     */
    protected static function booted(): void
    {
        static::deleting(function (Post $post): void {
            $post->attachments->each->delete();
        });
    }

    /**
     * Whether this post is visible only to its author and a chosen audience.
     */
    public function isRestricted(): bool
    {
        return $this->visibility === self::VISIBILITY_RESTRICTED;
    }

    /**
     * Limit the query to posts the given user is allowed to see within a thread
     * they can already open: every public post, plus restricted posts they
     * authored or were named in.
     *
     * @param  Builder<Post>  $query
     */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        $query->where(function (Builder $query) use ($user): void {
            $query->where('visibility', self::VISIBILITY_PUBLIC)
                ->orWhere('user_id', $user->id)
                ->orWhereHas('audience', fn (Builder $q) => $q->whereKey($user->id));
        });
    }

    /**
     * The members allowed to see this post when it is restricted.
     *
     * @return BelongsToMany<User, $this>
     */
    public function audience(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->withTimestamps();
    }

    /**
     * The thread this post belongs to.
     *
     * @return BelongsTo<Thread, $this>
     */
    public function thread(): BelongsTo
    {
        return $this->belongsTo(Thread::class);
    }

    /**
     * The earlier post this one quotes, if any.
     *
     * @return BelongsTo<Post, $this>
     */
    public function quotedPost(): BelongsTo
    {
        return $this->belongsTo(Post::class, 'quoted_post_id');
    }

    /**
     * The later posts that quote this one.
     *
     * @return HasMany<Post, $this>
     */
    public function quotedBy(): HasMany
    {
        return $this->hasMany(Post::class, 'quoted_post_id');
    }

    /**
     * Files attached to this post.
     *
     * @return HasMany<Attachment, $this>
     */
    public function attachments(): HasMany
    {
        return $this->hasMany(Attachment::class);
    }

    /**
     * Reactions left on this post.
     *
     * @return HasMany<Reaction, $this>
     */
    public function reactions(): HasMany
    {
        return $this->hasMany(Reaction::class);
    }

    /**
     * The member who wrote the post.
     *
     * @return BelongsTo<User, $this>
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Whether this post is the opening post of its thread.
     *
     * The opening post is the earliest post in the thread — the one created
     * alongside the thread itself.
     */
    public function isOpeningPost(): bool
    {
        return $this->id === $this->thread->posts->first()?->id;
    }

    /**
     * A URL that links straight to this post within its thread.
     */
    public function permalink(): string
    {
        return route('threads.show', $this->thread)."#post-{$this->id}";
    }
}
