<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreThreadRequest;
use App\Models\Attachment;
use App\Models\Category;
use App\Models\Post;
use App\Models\Thread;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ThreadController extends Controller
{
    /**
     * Show the new-thread form for a board.
     */
    public function create(Category $board): View
    {
        return view('threads.create', [
            'board' => $board,
        ]);
    }

    /**
     * Start a new thread with its opening post.
     */
    public function store(StoreThreadRequest $request, Category $board): RedirectResponse
    {
        $thread = DB::transaction(function () use ($request, $board): Thread {
            $thread = $board->threads()->create([
                'user_id' => $request->user()->id,
                'title' => $request->validated('title'),
                'last_posted_at' => now(),
            ]);

            $post = $thread->posts()->create([
                'user_id' => $request->user()->id,
                'body' => $request->validated('body'),
            ]);

            Attachment::storeUploads($post, $request->file('attachments', []));

            return $thread;
        });

        return redirect()
            ->route('threads.show', $thread)
            ->with('status', 'Thread posted.');
    }

    /**
     * Show a thread and the posts in it the member is allowed to see.
     */
    public function show(Request $request, Thread $thread): View
    {
        $this->authorize('view', $thread);

        $user = $request->user();

        $thread->load([
            'category',
            'author',
            'participants',
            'posts' => fn ($query) => $query->visibleTo($user),
            'posts.author',
            'posts.attachments',
            'posts.reactions',
            'posts.audience',
            'posts.quotedPost.author',
        ]);

        // Share the loaded thread (with its posts) back onto each post so the
        // opening-post check resolves in memory instead of re-querying per post.
        $thread->posts->each(fn (Post $post) => $post->setRelation('thread', $thread));

        // A ?quote=<id> link from a post pre-loads that post into the reply box.
        // The post list is already filtered to what the member may see, so a
        // match here is implicitly one they are allowed to quote.
        $quoting = ($id = $request->integer('quote'))
            ? $thread->posts->firstWhere('id', $id)
            : null;

        return view('threads.show', [
            'thread' => $thread,
            'quoting' => $quoting,
            'members' => User::query()->whereKeyNot($user->id)->orderBy('name')->get(['id', 'name']),
        ]);
    }

    /**
     * Delete a thread (author only).
     */
    public function destroy(Thread $thread): RedirectResponse
    {
        $this->authorize('delete', $thread);

        $board = $thread->category;
        $thread->delete();

        return redirect()
            ->route('boards.show', $board)
            ->with('status', 'Thread deleted.');
    }
}
