<?php

use App\Models\Attachment;
use App\Models\Category;
use App\Models\Post;
use App\Models\Thread;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('local');
});

test('a thread can be started with image attachments', function () {
    $user = User::factory()->create();
    $board = Category::factory()->create();

    $this->actingAs($user)->post(route('boards.threads.store', $board), [
        'title' => 'Fence photos',
        'body' => 'Pics of the new fence.',
        'attachments' => [
            UploadedFile::fake()->image('fence1.jpg'),
            UploadedFile::fake()->image('fence2.png'),
        ],
    ])->assertRedirect();

    $post = Thread::query()->sole()->posts()->first();

    expect($post->attachments)->toHaveCount(2)
        ->and($post->attachments->first()->original_name)->toBe('fence1.jpg')
        ->and($post->attachments->first()->isImage())->toBeTrue();

    $post->attachments->each(fn (Attachment $a) => Storage::disk('local')->assertExists($a->path));
});

test('a reply can include a pdf attachment', function () {
    $user = User::factory()->create();
    $thread = Thread::factory()->create();
    Post::factory()->for($thread)->create();

    $this->actingAs($user)->post(route('threads.posts.store', $thread), [
        'body' => 'Here is the receipt.',
        'attachments' => [UploadedFile::fake()->create('receipt.pdf', 120, 'application/pdf')],
    ])->assertRedirect();

    $reply = Post::query()->where('body', 'Here is the receipt.')->sole();

    expect($reply->attachments)->toHaveCount(1)
        ->and($reply->attachments->first()->isImage())->toBeFalse()
        ->and($reply->attachments->first()->original_name)->toBe('receipt.pdf');
});

test('disallowed file types are rejected', function () {
    $user = User::factory()->create();
    $board = Category::factory()->create();

    $this->actingAs($user)
        ->from(route('boards.threads.create', $board))
        ->post(route('boards.threads.store', $board), [
            'title' => 'Bad upload',
            'body' => 'Trying something nasty.',
            'attachments' => [UploadedFile::fake()->create('evil.exe', 10, 'application/octet-stream')],
        ])
        ->assertSessionHasErrors('attachments.0');

    expect(Thread::query()->count())->toBe(0)
        ->and(Attachment::query()->count())->toBe(0);
});

test('oversized files are rejected', function () {
    $user = User::factory()->create();
    $board = Category::factory()->create();

    $this->actingAs($user)
        ->from(route('boards.threads.create', $board))
        ->post(route('boards.threads.store', $board), [
            'title' => 'Huge file',
            'body' => 'Way too big.',
            'attachments' => [UploadedFile::fake()->create('huge.pdf', 11000, 'application/pdf')],
        ])
        ->assertSessionHasErrors('attachments.0');

    expect(Attachment::query()->count())->toBe(0);
});

test('an authenticated member can view and download an attachment', function () {
    $user = User::factory()->create();
    $post = Post::factory()->create();
    Storage::disk('local')->put('attachments/cat.png', 'image-bytes');
    $attachment = Attachment::factory()->for($post)->create([
        'path' => 'attachments/cat.png',
        'original_name' => 'cat.png',
    ]);

    $this->actingAs($user)->get(route('attachments.show', $attachment))->assertOk();

    $this->actingAs($user)->get(route('attachments.download', $attachment))
        ->assertOk()
        ->assertDownload('cat.png');
});

test('guests cannot fetch attachments', function () {
    $attachment = Attachment::factory()->create();

    $this->get(route('attachments.show', $attachment))->assertRedirect('/login');
});

test('a missing underlying file returns 404', function () {
    $user = User::factory()->create();
    $attachment = Attachment::factory()->create(['path' => 'attachments/gone.png']);

    $this->actingAs($user)->get(route('attachments.show', $attachment))->assertNotFound();
});

test('deleting a post removes its attachment files', function () {
    $user = User::factory()->create();
    $thread = Thread::factory()->for($user, 'author')->create();
    Post::factory()->for($thread)->for($user, 'author')->create();
    $reply = Post::factory()->for($thread)->for($user, 'author')->create();

    Storage::disk('local')->put('attachments/reply.png', 'x');
    $attachment = Attachment::factory()->for($reply)->create(['path' => 'attachments/reply.png']);

    $this->actingAs($user)->delete(route('posts.destroy', $reply))->assertRedirect();

    Storage::disk('local')->assertMissing('attachments/reply.png');
    expect(Attachment::query()->find($attachment->id))->toBeNull();
});

test('deleting a thread removes all attachment files', function () {
    $user = User::factory()->create();
    $thread = Thread::factory()->for($user, 'author')->create();
    $opener = Post::factory()->for($thread)->for($user, 'author')->create();

    Storage::disk('local')->put('attachments/opener.png', 'x');
    Attachment::factory()->for($opener)->create(['path' => 'attachments/opener.png']);

    $this->actingAs($user)->delete(route('threads.destroy', $thread))->assertRedirect();

    Storage::disk('local')->assertMissing('attachments/opener.png');
    expect(Attachment::query()->count())->toBe(0);
});

test('editing a post can remove and add attachments', function () {
    $user = User::factory()->create();
    $thread = Thread::factory()->for($user, 'author')->create();
    $post = Post::factory()->for($thread)->for($user, 'author')->create();

    Storage::disk('local')->put('attachments/old.png', 'x');
    $old = Attachment::factory()->for($post)->create(['path' => 'attachments/old.png']);

    $this->actingAs($user)->put(route('posts.update', $post), [
        'body' => $post->body,
        'remove' => [$old->id],
        'attachments' => [UploadedFile::fake()->image('new.png')],
    ])->assertRedirect();

    Storage::disk('local')->assertMissing('attachments/old.png');
    expect(Attachment::query()->find($old->id))->toBeNull();

    $post->load('attachments');
    expect($post->attachments)->toHaveCount(1)
        ->and($post->attachments->first()->original_name)->toBe('new.png');
    Storage::disk('local')->assertExists($post->attachments->first()->path);
});
