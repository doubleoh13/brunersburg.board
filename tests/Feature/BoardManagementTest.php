<?php

use App\Models\Category;
use App\Models\Post;
use App\Models\Thread;
use App\Models\User;
use Database\Seeders\CategorySeeder;

test('guests cannot reach board management', function () {
    $board = Category::factory()->create();

    $this->get(route('boards.create'))->assertRedirect('/login');
    $this->post(route('boards.store'), [])->assertRedirect('/login');
    $this->get(route('boards.edit', $board))->assertRedirect('/login');
    $this->put(route('boards.update', $board), [])->assertRedirect('/login');
    $this->delete(route('boards.destroy', $board))->assertRedirect('/login');
});

test('a member can create a board with a slug derived from the name', function () {
    $response = $this->actingAs(User::factory()->create())
        ->post(route('boards.store'), [
            'name' => 'Trail Rides',
            'description' => 'Plans and recaps.',
            'icon' => '🐴',
            'color' => 'amber',
            'position' => 3,
        ]);

    $board = Category::query()->sole();

    $response->assertRedirect(route('boards.show', $board));

    expect($board->name)->toBe('Trail Rides')
        ->and($board->slug)->toBe('trail-rides')
        ->and($board->color)->toBe('amber')
        ->and($board->position)->toBe(3);
});

test('creating a board requires a name and a valid color', function () {
    $this->actingAs(User::factory()->create())
        ->from(route('boards.create'))
        ->post(route('boards.store'), ['name' => '', 'color' => 'turquoise'])
        ->assertRedirect(route('boards.create'))
        ->assertSessionHasErrors(['name', 'color']);

    expect(Category::query()->count())->toBe(0);
});

test('board slugs stay unique', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('boards.store'), ['name' => 'Repairs', 'color' => 'emerald']);
    $this->actingAs($user)->post(route('boards.store'), ['name' => 'Repairs', 'color' => 'sky']);

    expect(Category::query()->pluck('slug')->all())->toContain('repairs', 'repairs-2');
});

test('a member can update a board without changing its slug', function () {
    $board = Category::factory()->create(['name' => 'Old Name', 'slug' => 'old-name']);

    $this->actingAs(User::factory()->create())
        ->put(route('boards.update', $board), [
            'name' => 'New Name',
            'description' => 'Updated.',
            'color' => 'rose',
            'position' => 1,
        ])
        ->assertRedirect(route('boards.show', $board->fresh()));

    $board->refresh();

    expect($board->name)->toBe('New Name')
        ->and($board->color)->toBe('rose')
        ->and($board->slug)->toBe('old-name');
});

test('a member can delete a board and its threads cascade', function () {
    $board = Category::factory()->create();
    $thread = Thread::factory()->for($board, 'category')->create();
    Post::factory()->for($thread)->count(2)->create();

    $this->actingAs(User::factory()->create())
        ->delete(route('boards.destroy', $board))
        ->assertRedirect(route('board'));

    expect(Category::query()->find($board->id))->toBeNull()
        ->and(Thread::query()->where('category_id', $board->id)->count())->toBe(0)
        ->and(Post::query()->where('thread_id', $thread->id)->count())->toBe(0);
});

test('the seeder provisions the standing boards', function () {
    $this->seed(CategorySeeder::class);

    expect(Category::query()->pluck('slug')->all())->toBe(['projects', 'deliveries', 'horses', 'work-schedules']);
});
