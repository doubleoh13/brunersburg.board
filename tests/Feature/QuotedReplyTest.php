<?php

use App\Models\Category;
use App\Models\Post;
use App\Models\Thread;
use App\Models\User;

/**
 * A public board thread with a public opening post and its author.
 *
 * @return array{0: Thread, 1: Post, 2: User}
 */
function threadWithOpeningPost(): array
{
    $author = User::factory()->create();
    $thread = Thread::factory()->for(Category::factory(), 'category')->for($author, 'author')->create();
    $opening = Post::factory()->for($thread)->for($author, 'author')->create(['body' => 'The opening post.']);

    return [$thread, $opening, $author];
}

test('a reply can quote an earlier post and links both ways', function () {
    [$thread, $opening, $author] = threadWithOpeningPost();
    $replier = User::factory()->create();

    $this->actingAs($replier)->post(route('threads.posts.store', $thread), [
        'body' => 'Replying to the first post.',
        'quoted_post_id' => $opening->id,
    ])->assertRedirect();

    $reply = Post::query()->where('body', 'Replying to the first post.')->sole();

    expect($reply->quoted_post_id)->toBe($opening->id);

    $this->actingAs($replier)->get(route('threads.show', $thread))
        ->assertOk()
        // The reply quotes the opening post...
        ->assertSee($author->name.' wrote:', false)
        // ...and the opening post backlinks to the replier.
        ->assertSee('Replied to by');
});

test('quoting a restricted post makes the reply inherit its audience automatically', function () {
    [$thread, , $author] = threadWithOpeningPost();
    $bob = User::factory()->create();
    $outsider = User::factory()->create();

    $restricted = Post::factory()->restricted()->for($thread)->for($author, 'author')->create([
        'body' => 'Ozzie, give Bob $100.',
    ]);
    $restricted->audience()->sync([$author->id, $bob->id]);

    // Bob replies with a bare "thanks!" — no visibility chosen at all.
    $this->actingAs($bob)->post(route('threads.posts.store', $thread), [
        'body' => 'thanks!',
        'quoted_post_id' => $restricted->id,
    ])->assertRedirect();

    $reply = Post::query()->where('body', 'thanks!')->sole();

    expect($reply->isRestricted())->toBeTrue()
        ->and($reply->quoted_post_id)->toBe($restricted->id)
        ->and($reply->audience->pluck('id')->all())->toEqualCanonicalizing([$author->id, $bob->id]);

    // The bare "thanks!" never leaks to someone outside the original audience.
    $this->actingAs($outsider)->get(route('threads.show', $thread))
        ->assertOk()
        ->assertDontSee('thanks!');
});

test('a member cannot quote a post they are not allowed to see', function () {
    [$thread, , $author] = threadWithOpeningPost();
    $bob = User::factory()->create();
    $outsider = User::factory()->create();

    $restricted = Post::factory()->restricted()->for($thread)->for($author, 'author')->create([
        'body' => 'Secret bonus.',
    ]);
    $restricted->audience()->sync([$author->id, $bob->id]);

    $this->actingAs($outsider)
        ->from(route('threads.show', $thread))
        ->post(route('threads.posts.store', $thread), [
            'body' => 'Fishing for the secret.',
            'quoted_post_id' => $restricted->id,
        ])
        ->assertSessionHasErrors('quoted_post_id');

    expect(Post::query()->where('body', 'Fishing for the secret.')->exists())->toBeFalse();
});

test('a reply cannot quote a post from a different thread', function () {
    [, $openingOne] = threadWithOpeningPost();
    [$threadTwo] = threadWithOpeningPost();
    $member = User::factory()->create();

    $this->actingAs($member)
        ->from(route('threads.show', $threadTwo))
        ->post(route('threads.posts.store', $threadTwo), [
            'body' => 'Wrong thread quote.',
            'quoted_post_id' => $openingOne->id,
        ])
        ->assertSessionHasErrors('quoted_post_id');

    expect(Post::query()->where('body', 'Wrong thread quote.')->exists())->toBeFalse();
});

test('the quote link preloads a viewable post into the reply box but hides ones you cannot see', function () {
    [$thread, $opening, $author] = threadWithOpeningPost();
    $bob = User::factory()->create();
    $outsider = User::factory()->create();

    $restricted = Post::factory()->restricted()->for($thread)->for($author, 'author')->create(['body' => 'Hidden note.']);
    $restricted->audience()->sync([$author->id, $bob->id]);

    // The opening post is public, so the quote link preloads it.
    $this->actingAs($outsider)->get(route('threads.show', ['thread' => $thread, 'quote' => $opening->id]))
        ->assertOk()
        ->assertSee('Quoting '.$author->name);

    // The restricted post is invisible to the outsider, so quoting it does nothing.
    $this->actingAs($outsider)->get(route('threads.show', ['thread' => $thread, 'quote' => $restricted->id]))
        ->assertOk()
        ->assertDontSee('Quoting');
});
