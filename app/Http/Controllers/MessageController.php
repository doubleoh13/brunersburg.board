<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePrivateThreadRequest;
use App\Models\Attachment;
use App\Models\Thread;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class MessageController extends Controller
{
    /**
     * The current member's private conversations, most recently active first.
     */
    public function index(Request $request): View
    {
        $threads = Thread::query()
            ->where('visibility', Thread::VISIBILITY_PRIVATE)
            ->whereHas('participants', fn ($query) => $query->whereKey($request->user()->id))
            ->with('participants', 'author')
            ->latest('last_posted_at')
            ->paginate(20);

        return view('messages.index', [
            'threads' => $threads,
        ]);
    }

    /**
     * Show the compose form for a new private conversation.
     */
    public function create(Request $request): View
    {
        return view('messages.create', [
            'members' => $this->otherMembers($request),
        ]);
    }

    /**
     * Start a private conversation with its opening message.
     */
    public function store(StorePrivateThreadRequest $request): RedirectResponse
    {
        $thread = DB::transaction(function () use ($request): Thread {
            $thread = Thread::query()->create([
                'user_id' => $request->user()->id,
                'title' => $request->validated('title') ?: 'Private message',
                'visibility' => Thread::VISIBILITY_PRIVATE,
                'last_posted_at' => now(),
            ]);

            $thread->participants()->sync($request->participantIds());

            $post = $thread->posts()->create([
                'user_id' => $request->user()->id,
                'body' => $request->validated('body'),
            ]);

            Attachment::storeUploads($post, $request->file('attachments', []));

            return $thread;
        });

        return redirect()
            ->route('threads.show', $thread)
            ->with('status', 'Message sent.');
    }

    /**
     * Every member except the one composing the message.
     *
     * @return Collection<int, User>
     */
    private function otherMembers(Request $request)
    {
        return User::query()
            ->whereKeyNot($request->user()->id)
            ->orderBy('name')
            ->get(['id', 'name']);
    }
}
