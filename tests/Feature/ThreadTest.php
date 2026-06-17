<?php

use App\Models\Category;
use App\Models\Post;
use App\Models\Thread;
use App\Models\User;

test('guests cannot reach a board or start threads', function () {
    $board = Category::factory()->create();

    $this->get(route('boards.show', $board))->assertRedirect('/login');
    $this->get(route('boards.threads.create', $board))->assertRedirect('/login');
});

test('a board lists its threads', function () {
    $this->actingAs(User::factory()->create());
    $board = Category::factory()->create();
    $thread = Thread::factory()->for($board, 'category')->create(['title' => 'Fence line down']);
    Post::factory()->for($thread)->create();

    $this->get(route('boards.show', $board))
        ->assertOk()
        ->assertSee('Fence line down');
});

test('a member can start a thread which creates the opening post', function () {
    $user = User::factory()->create();
    $board = Category::factory()->create();

    $response = $this->actingAs($user)->post(route('boards.threads.store', $board), [
        'title' => 'New round bale feeder',
        'body' => 'Picked up a new feeder, notes inside.',
    ]);

    $thread = Thread::query()->sole();

    $response->assertRedirect(route('threads.show', $thread));

    expect($thread->title)->toBe('New round bale feeder')
        ->and($thread->slug)->toBe('new-round-bale-feeder')
        ->and($thread->user_id)->toBe($user->id)
        ->and($thread->category_id)->toBe($board->id)
        ->and($thread->posts()->count())->toBe(1)
        ->and($thread->posts()->first()->body)->toBe('Picked up a new feeder, notes inside.');
});

test('starting a thread requires a title', function () {
    $board = Category::factory()->create();

    $this->actingAs(User::factory()->create())
        ->from(route('boards.threads.create', $board))
        ->post(route('boards.threads.store', $board), ['title' => '', 'body' => ''])
        ->assertRedirect(route('boards.threads.create', $board))
        ->assertSessionHasErrors('title');

    expect(Thread::query()->count())->toBe(0);
});

test('starting a thread requires an opening post body', function () {
    $board = Category::factory()->create();

    $this->actingAs(User::factory()->create())
        ->from(route('boards.threads.create', $board))
        ->post(route('boards.threads.store', $board), ['title' => 'No body here', 'body' => ''])
        ->assertRedirect(route('boards.threads.create', $board))
        ->assertSessionHasErrors('body');

    expect(Thread::query()->count())->toBe(0);
});

test('thread slugs stay unique', function () {
    $user = User::factory()->create();
    $board = Category::factory()->create();

    $payload = ['title' => 'Same Title', 'body' => 'Body text here.'];
    $this->actingAs($user)->post(route('boards.threads.store', $board), $payload);
    $this->actingAs($user)->post(route('boards.threads.store', $board), $payload);

    expect(Thread::query()->pluck('slug')->all())->toBe(['same-title', 'same-title-2']);
});

test('the thread view shows posts in order', function () {
    $this->actingAs(User::factory()->create());
    $thread = Thread::factory()->create();
    Post::factory()->for($thread)->create(['body' => 'First message']);
    Post::factory()->for($thread)->create(['body' => 'Second message']);

    $this->get(route('threads.show', $thread))
        ->assertOk()
        ->assertSeeInOrder(['First message', 'Second message']);
});

test('the author can delete their thread and its posts cascade', function () {
    $user = User::factory()->create();
    $thread = Thread::factory()->for($user, 'author')->create();
    Post::factory()->for($thread)->count(2)->create();

    $this->actingAs($user)
        ->delete(route('threads.destroy', $thread))
        ->assertRedirect(route('boards.show', $thread->category));

    expect(Thread::query()->find($thread->id))->toBeNull()
        ->and(Post::query()->where('thread_id', $thread->id)->count())->toBe(0);
});

test('a member cannot delete someone else thread', function () {
    $thread = Thread::factory()->create();

    $this->actingAs(User::factory()->create())
        ->delete(route('threads.destroy', $thread))
        ->assertForbidden();

    expect(Thread::query()->find($thread->id))->not->toBeNull();
});
