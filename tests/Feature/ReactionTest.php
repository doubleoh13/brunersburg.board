<?php

use App\Models\Post;
use App\Models\Reaction;
use App\Models\Thread;
use App\Models\User;

test('guests cannot react', function () {
    $post = Post::factory()->create();

    $this->post(route('posts.reactions.toggle', $post), ['emoji' => '👍'])
        ->assertRedirect('/login');

    expect(Reaction::query()->count())->toBe(0);
});

test('a member can add a reaction to a post', function () {
    $user = User::factory()->create();
    $post = Post::factory()->create();

    $this->actingAs($user)
        ->post(route('posts.reactions.toggle', $post), ['emoji' => '👍'])
        ->assertRedirect(route('threads.show', $post->thread).'#post-'.$post->id);

    $this->assertDatabaseHas('reactions', [
        'post_id' => $post->id,
        'user_id' => $user->id,
        'emoji' => '👍',
    ]);
});

test('reacting with the same emoji again removes it', function () {
    $user = User::factory()->create();
    $post = Post::factory()->create();
    Reaction::factory()->for($post)->for($user)->create(['emoji' => '❤️']);

    $this->actingAs($user)->post(route('posts.reactions.toggle', $post), ['emoji' => '❤️']);

    expect(Reaction::query()->count())->toBe(0);
});

test('a member can leave different emojis on the same post', function () {
    $user = User::factory()->create();
    $post = Post::factory()->create();

    $this->actingAs($user)->post(route('posts.reactions.toggle', $post), ['emoji' => '👍']);
    $this->actingAs($user)->post(route('posts.reactions.toggle', $post), ['emoji' => '🎉']);

    expect($post->reactions()->count())->toBe(2);
});

test('different members can react with the same emoji', function () {
    $post = Post::factory()->create();

    $this->actingAs(User::factory()->create())->post(route('posts.reactions.toggle', $post), ['emoji' => '🐴']);
    $this->actingAs(User::factory()->create())->post(route('posts.reactions.toggle', $post), ['emoji' => '🐴']);

    expect($post->reactions()->where('emoji', '🐴')->count())->toBe(2);
});

test('unknown emojis are rejected', function () {
    $user = User::factory()->create();
    $post = Post::factory()->create();

    $this->actingAs($user)
        ->post(route('posts.reactions.toggle', $post), ['emoji' => '💩'])
        ->assertSessionHasErrors('emoji');

    expect(Reaction::query()->count())->toBe(0);
});

test('the thread view shows reaction counts', function () {
    $user = User::factory()->create();
    $post = Post::factory()->create();
    Reaction::factory()->for($post)->count(1)->create(['emoji' => '👍']);
    Reaction::factory()->for($post)->create(['emoji' => '👍']);

    $this->actingAs($user)
        ->get(route('threads.show', $post->thread))
        ->assertOk()
        ->assertSee('👍')
        ->assertSee('2');
});

test('deleting a post removes its reactions', function () {
    $author = User::factory()->create();
    $thread = Thread::factory()->for($author, 'author')->create();
    Post::factory()->for($thread)->for($author, 'author')->create();
    $reply = Post::factory()->for($thread)->for($author, 'author')->create();
    Reaction::factory()->for($reply)->count(3)->create();

    $this->actingAs($author)->delete(route('posts.destroy', $reply))->assertRedirect();

    expect(Reaction::query()->count())->toBe(0);
});
