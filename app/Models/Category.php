<?php

namespace App\Models;

use Database\Factories\CategoryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

#[Fillable(['name', 'slug', 'description', 'icon', 'color', 'position'])]
class Category extends Model
{
    /** @use HasFactory<CategoryFactory> */
    use HasFactory;

    /**
     * The selectable tile colors a board may use.
     *
     * @var list<string>
     */
    public const COLORS = ['emerald', 'amber', 'sky', 'rose', 'lime', 'violet', 'stone'];

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /**
     * Threads posted on this board, most recently active first.
     *
     * @return HasMany<Thread, $this>
     */
    public function threads(): HasMany
    {
        return $this->hasMany(Thread::class)->latest('last_posted_at');
    }

    /**
     * Assign a unique slug from the name on creation, and always read boards
     * in display order.
     */
    protected static function booted(): void
    {
        static::creating(function (Category $board): void {
            $board->slug ??= static::uniqueSlug($board->name);
        });

        static::addGlobalScope('ordered', function ($query) {
            $query->orderBy('position')->orderBy('name');
        });
    }

    /**
     * Build a slug from the name that does not collide with an existing one.
     */
    protected static function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'board';
        $slug = $base;
        $suffix = 2;

        while (static::query()->withoutGlobalScope('ordered')->where('slug', $slug)->exists()) {
            $slug = "{$base}-{$suffix}";
            $suffix++;
        }

        return $slug;
    }
}
