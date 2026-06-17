<?php

namespace App\Models;

use Database\Factories\ThreadFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

#[Fillable(['category_id', 'user_id', 'title', 'slug', 'visibility', 'last_posted_at'])]
class Thread extends Model
{
    /** @use HasFactory<ThreadFactory> */
    use HasFactory;

    public const VISIBILITY_PUBLIC = 'public';

    public const VISIBILITY_PRIVATE = 'private';

    /**
     * The attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'last_posted_at' => 'datetime',
        ];
    }

    /**
     * Assign a unique slug on creation — derived from the title for public
     * threads, opaque for private ones so a subject never leaks into the URL.
     */
    protected static function booted(): void
    {
        static::creating(function (Thread $thread): void {
            $thread->slug ??= static::uniqueSlug(
                $thread->isPrivate() ? Str::lower(Str::random(10)) : (string) $thread->title
            );
        });

        static::deleting(function (Thread $thread): void {
            $thread->posts->each->delete();
        });
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /**
     * Whether this thread is a private conversation limited to its participants.
     */
    public function isPrivate(): bool
    {
        return $this->visibility === self::VISIBILITY_PRIVATE;
    }

    /**
     * Limit the query to threads the given user is allowed to see: any public
     * thread, plus private threads they take part in.
     *
     * @param  Builder<Thread>  $query
     */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        $query->where(function (Builder $query) use ($user): void {
            $query->where('visibility', self::VISIBILITY_PUBLIC)
                ->orWhereHas('participants', fn (Builder $q) => $q->whereKey($user->id));
        });
    }

    /**
     * The board this thread lives on, or null for a private conversation.
     *
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * The members of a private conversation.
     *
     * @return BelongsToMany<User, $this>
     */
    public function participants(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->withTimestamps();
    }

    /**
     * The member who started the thread.
     *
     * @return BelongsTo<User, $this>
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Every post in the thread, oldest first.
     *
     * @return HasMany<Post, $this>
     */
    public function posts(): HasMany
    {
        return $this->hasMany(Post::class)->oldest();
    }

    /**
     * Build a slug from the title that does not collide with an existing one.
     */
    protected static function uniqueSlug(string $title): string
    {
        $base = Str::slug($title) ?: 'thread';
        $slug = $base;
        $suffix = 2;

        while (static::query()->where('slug', $slug)->exists()) {
            $slug = "{$base}-{$suffix}";
            $suffix++;
        }

        return $slug;
    }
}
