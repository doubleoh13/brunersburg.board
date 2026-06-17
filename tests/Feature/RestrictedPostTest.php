<?php

use App\Models\Attachment;
use App\Models\Category;
use App\Models\Post;
use App\Models\Reaction;
use App\Models\Thread;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

/**
 * A public board thread with a public opening post, ready for replies.
 *
 * @return array{0: Thread, 1: User}
 */
function publicThread(): array
{
    $author = User::factory()->create();
    $thread = Thread::factory()->for(Category::factory(), 'category')->for($author, 'author')->create();
    Post::factory()->for($thread)->for($author, 'author')->create(['body' => 'Opening post.']);

    return [$thread, $author];
}

test('an author can post a reply limited to a chosen audience', function () {
    [$thread, $boss] = publicThread();
    $steve = User::factory()->create();

    $this->actingAs($boss)->post(route('threads.posts.store', $thread), [
        'body' => 'Steve gets a $100 bonus.',
        'visibility' => 'restricted',
        'audience' => [$steve->id],
    ])->assertRedirect();

    $post = Post::query()->where('body', 'Steve gets a $100 bonus.')->sole();

    expect($post->isRestricted())->toBeTrue()
        // The author is always added to the audience alongside the people picked.
        ->and($post->audience->pluck('id')->all())->toEqualCanonicalizing([$boss->id, $steve->id]);
});

test('a restricted reply requires at least one recipient', function () {
    [$thread, $boss] = publicThread();

    $this->actingAs($boss)
        ->from(route('threads.show', $thread))
        ->post(route('threads.posts.store', $thread), ['body' => 'Secret', 'visibility' => 'restricted'])
        ->assertSessionHasErrors('audience');

    expect(Post::query()->where('body', 'Secret')->exists())->toBeFalse();
});

test('a targeted member sees the restricted post', function () {
    [$thread, $boss] = publicThread();
    $steve = User::factory()->create();
    $post = Post::factory()->restricted()->for($thread)->for($boss, 'author')->create(['body' => 'Bonus for Steve']);
    $post->audience()->sync([$boss->id, $steve->id]);

    $this->actingAs($steve)->get(route('threads.show', $thread))
        ->assertOk()
        ->assertSee('Bonus for Steve')
        ->assertSee('Private message');
});

test('a non-audience member cannot see the restricted post at all', function () {
    [$thread, $boss] = publicThread();
    $steve = User::factory()->create();
    $outsider = User::factory()->create();
    $post = Post::factory()->restricted()->for($thread)->for($boss, 'author')->create(['body' => 'Bonus for Steve']);
    $post->audience()->sync([$boss->id, $steve->id]);

    $this->actingAs($outsider)->get(route('threads.show', $thread))
        ->assertOk()
        ->assertSee('Opening post.')
        ->assertDontSee('Bonus for Steve');
});

test('a non-audience member cannot react to a restricted post', function () {
    [$thread, $boss] = publicThread();
    $outsider = User::factory()->create();
    $post = Post::factory()->restricted()->for($thread)->for($boss, 'author')->create();
    $post->audience()->sync([$boss->id]);

    $this->actingAs($outsider)
        ->post(route('posts.reactions.toggle', $post), ['emoji' => Reaction::EMOJIS[0]])
        ->assertForbidden();

    expect(Reaction::query()->count())->toBe(0);
});

test('a restricted attachment is gated to its audience', function () {
    Storage::fake('local');
    [$thread, $boss] = publicThread();
    $steve = User::factory()->create();
    $outsider = User::factory()->create();

    $post = Post::factory()->restricted()->for($thread)->for($boss, 'author')->create();
    $post->audience()->sync([$boss->id, $steve->id]);
    $attachment = Attachment::factory()->document()->for($post)->create();
    Storage::disk('local')->put($attachment->path, 'bonus letter');

    $this->actingAs($outsider)->get(route('attachments.download', $attachment))->assertForbidden();
    $this->actingAs($steve)->get(route('attachments.download', $attachment))->assertOk();
});

test('restricted replies are left out of the board reply count for outsiders', function () {
    [$thread, $boss] = publicThread();
    $steve = User::factory()->create();
    $outsider = User::factory()->create();
    $post = Post::factory()->restricted()->for($thread)->for($boss, 'author')->create();
    $post->audience()->sync([$boss->id, $steve->id]);

    $board = $thread->category;

    // Outsider sees only the opening post: no replies.
    $this->actingAs($outsider)->get(route('boards.show', $board))->assertSee('0 replies');
    // The targeted member sees the restricted reply counted.
    $this->actingAs($steve)->get(route('boards.show', $board))->assertSee('1 reply');
});
