<?php

use App\Models\Category;
use App\Models\Post;
use App\Models\Thread;
use App\Models\User;

test('guests cannot reach the inbox or compose', function () {
    $this->get(route('messages.index'))->assertRedirect('/login');
    $this->get(route('messages.create'))->assertRedirect('/login');
    $this->post(route('messages.store'), [])->assertRedirect('/login');
});

test('a member can start a private conversation with an opening message', function () {
    $boss = User::factory()->create();
    $steve = User::factory()->create();
    $ann = User::factory()->create();

    $response = $this->actingAs($boss)->post(route('messages.store'), [
        'title' => 'Quarter plans',
        'body' => 'Keep this between us three.',
        'recipients' => [$steve->id, $ann->id],
    ]);

    $thread = Thread::query()->where('visibility', 'private')->sole();

    $response->assertRedirect(route('threads.show', $thread));

    expect($thread->participants->pluck('id')->all())->toEqualCanonicalizing([$boss->id, $steve->id, $ann->id])
        ->and($thread->category_id)->toBeNull()
        ->and($thread->posts()->first()->body)->toBe('Keep this between us three.');
});

test('a conversation needs at least one recipient that is not yourself', function () {
    $boss = User::factory()->create();

    $this->actingAs($boss)
        ->from(route('messages.create'))
        ->post(route('messages.store'), ['body' => 'Hi', 'recipients' => [$boss->id]])
        ->assertSessionHasErrors('recipients.0');

    $this->actingAs($boss)
        ->from(route('messages.create'))
        ->post(route('messages.store'), ['body' => 'Hi'])
        ->assertSessionHasErrors('recipients');

    expect(Thread::query()->count())->toBe(0);
});

test('a participant can view and reply to a private conversation', function () {
    $boss = User::factory()->create();
    $steve = User::factory()->create();
    $thread = Thread::factory()->private()->for($boss, 'author')->create();
    $thread->participants()->sync([$boss->id, $steve->id]);
    Post::factory()->for($thread)->for($boss, 'author')->create(['body' => 'Opening DM.']);

    $this->actingAs($steve)->get(route('threads.show', $thread))
        ->assertOk()
        ->assertSee('Opening DM.');

    $this->actingAs($steve)->post(route('threads.posts.store', $thread), ['body' => 'Got it.'])
        ->assertRedirect();

    expect($thread->posts()->count())->toBe(2);
});

test('a non-participant cannot view or reply to a private conversation', function () {
    $boss = User::factory()->create();
    $outsider = User::factory()->create();
    $thread = Thread::factory()->private()->for($boss, 'author')->create();
    $thread->participants()->sync([$boss->id]);
    Post::factory()->for($thread)->for($boss, 'author')->create(['body' => 'Private stuff.']);

    $this->actingAs($outsider)->get(route('threads.show', $thread))->assertForbidden();
    $this->actingAs($outsider)->post(route('threads.posts.store', $thread), ['body' => 'Intruding.'])->assertForbidden();

    expect($thread->posts()->count())->toBe(1);
});

test('private conversations never appear on a board', function () {
    $member = User::factory()->create();
    $board = Category::factory()->create();
    Thread::factory()->for($board, 'category')->for($member, 'author')->create(['title' => 'Public notice']);

    $private = Thread::factory()->private()->for($member, 'author')->create(['title' => 'Hush hush']);
    $private->participants()->sync([$member->id]);

    $this->actingAs($member)->get(route('boards.show', $board))
        ->assertSee('Public notice')
        ->assertDontSee('Hush hush');
});

test('the inbox lists only conversations the member takes part in', function () {
    $boss = User::factory()->create();
    $steve = User::factory()->create();

    $mine = Thread::factory()->private()->for($boss, 'author')->create(['title' => 'Mine to see']);
    $mine->participants()->sync([$boss->id, $steve->id]);

    $theirs = Thread::factory()->private()->for($steve, 'author')->create(['title' => 'Not for me']);
    $theirs->participants()->sync([$steve->id]);

    $this->actingAs($boss)->get(route('messages.index'))
        ->assertOk()
        ->assertSee('Mine to see')
        ->assertDontSee('Not for me');
});
