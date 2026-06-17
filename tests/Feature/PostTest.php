<?php

use App\Models\Post;
use App\Models\Thread;
use App\Models\User;

/**
 * Build a thread with its opening post already in place.
 */
function threadWithOpener(?User $author = null): Thread
{
    $author ??= User::factory()->create();
    $thread = Thread::factory()->for($author, 'author')->create(['last_posted_at' => now()->subDay()]);
    Post::factory()->for($thread)->for($author, 'author')->create();

    return $thread;
}

test('a member can reply to a thread and it bumps last activity', function () {
    $thread = threadWithOpener();
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('threads.posts.store', $thread), ['body' => 'Sounds good to me.'])
        ->assertRedirect();

    $reply = Post::query()->where('body', 'Sounds good to me.')->sole();

    expect($thread->posts()->count())->toBe(2)
        ->and($reply->user_id)->toBe($user->id)
        ->and($thread->fresh()->last_posted_at->timestamp)->toBe($reply->created_at->timestamp);
});

test('a reply requires a body', function () {
    $thread = threadWithOpener();

    $this->actingAs(User::factory()->create())
        ->post(route('threads.posts.store', $thread), ['body' => ''])
        ->assertSessionHasErrors('body');

    expect($thread->posts()->count())->toBe(1);
});

test('the author can edit their post', function () {
    $author = User::factory()->create();
    $thread = threadWithOpener();
    $post = Post::factory()->for($thread)->for($author, 'author')->create(['body' => 'Original']);

    $this->actingAs($author)
        ->put(route('posts.update', $post), ['body' => 'Edited body'])
        ->assertRedirect();

    expect($post->fresh()->body)->toBe('Edited body');
});

test('a member cannot edit another member post', function () {
    $thread = threadWithOpener();
    $post = Post::factory()->for($thread)->create(['body' => 'Hands off']);

    $this->actingAs(User::factory()->create())
        ->get(route('posts.edit', $post))
        ->assertForbidden();

    $this->actingAs(User::factory()->create())
        ->put(route('posts.update', $post), ['body' => 'Hacked'])
        ->assertForbidden();

    expect($post->fresh()->body)->toBe('Hands off');
});

test('the author can delete a reply but not the opening post', function () {
    $author = User::factory()->create();
    $thread = threadWithOpener($author);
    $reply = Post::factory()->for($thread)->for($author, 'author')->create();

    $opener = $thread->posts()->first();

    $this->actingAs($author)
        ->delete(route('posts.destroy', $opener))
        ->assertForbidden();

    $this->actingAs($author)
        ->delete(route('posts.destroy', $reply))
        ->assertRedirect(route('threads.show', $thread));

    expect(Post::query()->find($reply->id))->toBeNull()
        ->and(Post::query()->find($opener->id))->not->toBeNull();
});
