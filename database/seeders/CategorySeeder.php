<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    /**
     * The default farm boards.
     *
     * @var list<array{name: string, description: string, icon: string, color: string}>
     */
    private const BOARDS = [
        ['name' => 'Projects', 'description' => 'Barn builds, repairs, and the to-do list.', 'icon' => '📋', 'color' => 'emerald'],
        ['name' => 'Deliveries', 'description' => 'Feed, hay, and shavings shipments and pickups.', 'icon' => '📦', 'color' => 'sky'],
        ['name' => 'Horses', 'description' => 'Care, health, farrier, and vet notes for the herd.', 'icon' => '🐴', 'color' => 'amber'],
        ['name' => 'Work Schedules', 'description' => 'Shifts, coverage, and who\'s on when.', 'icon' => '📅', 'color' => 'violet'],
    ];

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach (self::BOARDS as $position => $board) {
            Category::query()->updateOrCreate(
                ['slug' => str($board['name'])->slug()],
                [...$board, 'position' => $position],
            );
        }
    }
}
