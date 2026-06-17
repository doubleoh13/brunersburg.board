<?php

namespace Database\Factories;

use App\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Category>
 */
class CategoryFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = $this->faker->unique()->words(2, true);

        return [
            'name' => ucwords($name),
            'slug' => str($name)->slug(),
            'description' => $this->faker->sentence(),
            'icon' => $this->faker->randomElement(['📋', '🚜', '🌾', '📦', '🛠️', '📣']),
            'color' => $this->faker->randomElement(['emerald', 'amber', 'sky', 'rose', 'violet', 'stone']),
            'position' => $this->faker->numberBetween(0, 20),
        ];
    }
}
