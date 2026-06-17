<?php

namespace Database\Factories;

use App\Models\Post;
use App\Models\Thread;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Post>
 */
class PostFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'thread_id' => Thread::factory(),
            'user_id' => User::factory(),
            'body' => $this->faker->paragraphs(2, true),
            'visibility' => Post::VISIBILITY_PUBLIC,
        ];
    }

    /**
     * A post visible only to its author and a chosen audience.
     */
    public function restricted(): static
    {
        return $this->state(fn (): array => [
            'visibility' => Post::VISIBILITY_RESTRICTED,
        ]);
    }
}
