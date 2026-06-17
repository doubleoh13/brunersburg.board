<?php

namespace Database\Factories;

use App\Models\Attachment;
use App\Models\Post;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Attachment>
 */
class AttachmentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = $this->faker->unique()->slug(2);

        return [
            'post_id' => Post::factory(),
            'disk' => 'local',
            'path' => "attachments/{$name}.png",
            'original_name' => "{$name}.png",
            'mime_type' => 'image/png',
            'size' => $this->faker->numberBetween(1_000, 5_000_000),
        ];
    }

    /**
     * A non-image document attachment.
     */
    public function document(): static
    {
        return $this->state(function (): array {
            $name = $this->faker->unique()->slug(2);

            return [
                'path' => "attachments/{$name}.pdf",
                'original_name' => "{$name}.pdf",
                'mime_type' => 'application/pdf',
            ];
        });
    }
}
