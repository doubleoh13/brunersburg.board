<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Thread;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Thread>
 */
class ThreadFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'category_id' => Category::factory(),
            'user_id' => User::factory(),
            'title' => rtrim($this->faker->sentence(), '.'),
            'visibility' => Thread::VISIBILITY_PUBLIC,
            'last_posted_at' => now(),
        ];
    }

    /**
     * A private conversation that lives off any board.
     */
    public function private(): static
    {
        return $this->state(fn (): array => [
            'category_id' => null,
            'visibility' => Thread::VISIBILITY_PRIVATE,
            'title' => 'Private message',
        ]);
    }
}
