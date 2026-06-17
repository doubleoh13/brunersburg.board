<?php

namespace App\Http\Controllers;

use App\Http\Requests\ToggleReactionRequest;
use App\Models\Post;
use App\Models\Reaction;
use Illuminate\Http\RedirectResponse;

class ReactionController extends Controller
{
    /**
     * Toggle the current member's reaction on a post.
     */
    public function toggle(ToggleReactionRequest $request, Post $post): RedirectResponse
    {
        $this->authorize('view', $post);

        $attributes = [
            'post_id' => $post->id,
            'user_id' => $request->user()->id,
            'emoji' => $request->validated('emoji'),
        ];

        $existing = Reaction::query()->where($attributes)->first();

        if ($existing) {
            $existing->delete();
        } else {
            Reaction::query()->create($attributes);
        }

        return redirect()->to($post->permalink());
    }
}
