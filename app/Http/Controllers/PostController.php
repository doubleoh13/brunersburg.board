<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePostRequest;
use App\Http\Requests\UpdatePostRequest;
use App\Models\Attachment;
use App\Models\Post;
use App\Models\Thread;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PostController extends Controller
{
    /**
     * Add a reply to a thread, optionally limited to a chosen audience.
     */
    public function store(StorePostRequest $request, Thread $thread): RedirectResponse
    {
        $this->authorize('reply', $thread);

        $quoted = $request->quotedPost();
        $restricted = $request->isRestricted();
        $audienceIds = $restricted ? $request->audienceIds() : [];

        // Replying to a restricted post inherits its exact audience, so a "thanks!"
        // can never end up visible to anyone the original wasn't — no need for the
        // replier to remember to lock it down themselves.
        if ($quoted && $quoted->isRestricted()) {
            $restricted = true;
            $audienceIds = $quoted->audience->pluck('id')
                ->push($request->user()->id)
                ->unique()
                ->values()
                ->all();
        }

        $post = $thread->posts()->create([
            'user_id' => $request->user()->id,
            'body' => $request->validated('body'),
            'visibility' => $restricted ? Post::VISIBILITY_RESTRICTED : Post::VISIBILITY_PUBLIC,
            'quoted_post_id' => $quoted?->id,
        ]);

        if ($restricted) {
            $post->audience()->sync($audienceIds);
        }

        Attachment::storeUploads($post, $request->file('attachments', []));

        $thread->forceFill(['last_posted_at' => $post->created_at])->save();

        return redirect()
            ->to($post->permalink())
            ->with('status', $restricted ? 'Private reply posted.' : 'Reply posted.');
    }

    /**
     * Show the edit form for a reply.
     */
    public function edit(Post $post): View
    {
        $this->authorize('update', $post);

        return view('posts.edit', [
            'post' => $post->load('thread', 'attachments'),
        ]);
    }

    /**
     * Update a reply.
     */
    public function update(UpdatePostRequest $request, Post $post): RedirectResponse
    {
        $post->update(['body' => $request->validated('body')]);

        if ($remove = $request->validated('remove')) {
            $post->attachments()->whereIn('id', $remove)->get()->each->delete();
        }

        Attachment::storeUploads($post, $request->file('attachments', []));

        return redirect()
            ->to($post->permalink())
            ->with('status', 'Post updated.');
    }

    /**
     * Delete a reply (author only, never the opening post).
     */
    public function destroy(Post $post): RedirectResponse
    {
        $this->authorize('delete', $post);

        $thread = $post->thread;
        $post->delete();

        return redirect()
            ->route('threads.show', $thread)
            ->with('status', 'Post deleted.');
    }
}
