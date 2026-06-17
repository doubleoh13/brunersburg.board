<x-layouts.app :title="$thread->title">

    {{-- Breadcrumb --}}
    <nav class="mb-4 flex items-center gap-1.5 text-sm text-stone-400">
        @if ($thread->isPrivate())
            <a href="{{ route('messages.index') }}" class="hover:text-stone-600">Messages</a>
        @else
            <a href="{{ route('board') }}" class="hover:text-stone-600">Board</a>
            <span>/</span>
            <a href="{{ route('boards.show', $thread->category) }}" class="hover:text-stone-600">{{ $thread->category->name }}</a>
        @endif
    </nav>

    <div class="mb-5 flex items-start justify-between gap-4">
        <div class="min-w-0">
            <div class="flex items-center gap-2">
                @if ($thread->isPrivate())
                    <span class="rounded bg-amber-100 px-1.5 py-0.5 text-xs font-semibold text-amber-700">🔒 Private</span>
                @endif
                <h1 class="text-2xl font-semibold tracking-tight text-stone-800">{{ $thread->title }}</h1>
            </div>
            @if ($thread->isPrivate())
                <p class="mt-1 text-sm text-stone-500">Between {{ $thread->participants->pluck('name')->join(', ', ' and ') }}</p>
            @endif
        </div>

        @can('delete', $thread)
            <form method="POST" action="{{ route('threads.destroy', $thread) }}" class="shrink-0"
                  onsubmit="return confirm('Delete this entire thread? This cannot be undone.');">
                @csrf
                @method('DELETE')
                <button type="submit"
                        class="rounded-md border border-barn/30 px-3 py-1.5 text-sm font-medium text-barn transition hover:bg-barn/10">
                    Delete thread
                </button>
            </form>
        @endcan
    </div>

    {{-- Posts --}}
    @php($quotesByTarget = $thread->posts->whereNotNull('quoted_post_id')->groupBy('quoted_post_id'))
    <div class="space-y-4">
        @foreach ($thread->posts as $post)
            @php($restricted = $post->isRestricted())
            <article id="post-{{ $post->id }}"
                     @class([
                         'overflow-hidden rounded-lg border bg-white shadow-sm',
                         'border-amber-300 ring-1 ring-amber-200' => $restricted,
                         'border-pasture/30' => ! $restricted && $loop->first,
                         'border-stone-200' => ! $restricted && ! $loop->first,
                     ])>
                <header @class([
                            'flex items-center justify-between gap-3 border-b px-5 py-3',
                            'border-amber-200 bg-amber-50' => $restricted,
                            'border-stone-100 bg-pasture/5' => ! $restricted && $loop->first,
                            'border-stone-100 bg-stone-50' => ! $restricted && ! $loop->first,
                        ])>
                    <div class="flex items-center gap-2.5">
                        <span class="flex h-8 w-8 items-center justify-center rounded-full bg-stone-200 text-sm font-semibold text-stone-600">
                            {{ Str::upper(Str::substr($post->author->name, 0, 1)) }}
                        </span>
                        <div class="text-sm">
                            <span class="font-semibold text-stone-700">{{ $post->author->name }}</span>
                            @if ($loop->first && ! $thread->isPrivate())
                                <span class="ml-1 rounded bg-pasture/15 px-1.5 py-0.5 text-xs font-medium text-pasture">OP</span>
                            @endif
                        </div>
                    </div>
                    <div class="flex items-center gap-3 text-xs text-stone-400">
                        <time datetime="{{ $post->created_at->toIso8601String() }}" title="{{ $post->created_at }}">
                            {{ $post->created_at->diffForHumans() }}
                        </time>
                        @if ($post->updated_at->gt($post->created_at))
                            <span class="italic">edited</span>
                        @endif
                    </div>
                </header>

                @if ($restricted)
                    <div class="flex items-center gap-2 border-b border-amber-100 bg-amber-50/60 px-5 py-2 text-xs text-amber-700">
                        <span>🔒</span>
                        <span><span class="font-semibold">Private message</span> — only visible to {{ $post->audience->pluck('name')->join(', ', ' and ') }}</span>
                    </div>
                @endif

                <div class="px-5 py-4 text-sm leading-relaxed text-stone-700">
                    @if ($post->quotedPost)
                        <a href="#post-{{ $post->quotedPost->id }}"
                           class="mb-3 block rounded-md border-l-4 border-stone-300 bg-stone-50 px-3 py-2 transition hover:bg-stone-100">
                            <span class="block text-xs font-semibold text-stone-400">{{ $post->quotedPost->author->name }} wrote:</span>
                            <span class="line-clamp-2 text-stone-500">{{ Str::limit($post->quotedPost->body, 160) }}</span>
                        </a>
                    @endif

                    {!! nl2br(e($post->body)) !!}
                    <x-attachments :attachments="$post->attachments" />
                    <x-reactions :post="$post" />

                    @php($backlinks = $quotesByTarget->get($post->id))
                    @if ($backlinks)
                        <div class="mt-3 border-t border-stone-100 pt-2 text-xs text-stone-400">
                            Replied to by
                            @foreach ($backlinks as $ref)<a href="#post-{{ $ref->id }}" class="font-medium text-pasture hover:underline">{{ $ref->author->name }}</a>@unless ($loop->last), @endunless @endforeach
                        </div>
                    @endif
                </div>

                <footer class="flex items-center justify-end gap-2 border-t border-stone-100 px-5 py-2">
                    <a href="{{ route('threads.show', $thread) }}?quote={{ $post->id }}#reply-form"
                       class="text-xs font-medium text-stone-500 hover:text-stone-700">
                        Quote
                    </a>
                    @if (auth()->id() === $post->user_id)
                        <span class="text-stone-300">·</span>
                        <a href="{{ route('posts.edit', $post) }}" class="text-xs font-medium text-stone-500 hover:text-stone-700">
                            Edit
                        </a>
                        @can('delete', $post)
                            <span class="text-stone-300">·</span>
                            <form method="POST" action="{{ route('posts.destroy', $post) }}"
                                  onsubmit="return confirm('Delete this post?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-xs font-medium text-barn/80 hover:text-barn">Delete</button>
                            </form>
                        @endcan
                    @endif
                </footer>
            </article>
        @endforeach
    </div>

    {{-- Reply --}}
    <div id="reply-form" class="mt-6 scroll-mt-6 rounded-lg border border-stone-200 bg-white p-5 shadow-sm">
        <h2 class="mb-3 text-sm font-semibold uppercase tracking-wide text-stone-500">Reply</h2>

        <x-form-errors class="mb-3" />

        <form method="POST" action="{{ route('threads.posts.store', $thread) }}" enctype="multipart/form-data" class="space-y-3">
            @csrf

            @if ($quoting)
                <input type="hidden" name="quoted_post_id" value="{{ $quoting->id }}">
                <div class="rounded-md border-l-4 border-pasture/40 bg-pasture/5 px-3 py-2">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-semibold text-stone-500">Quoting {{ $quoting->author->name }}</span>
                        <a href="{{ route('threads.show', $thread) }}#reply-form" class="text-xs text-stone-400 hover:text-stone-600">Remove</a>
                    </div>
                    <p class="mt-1 line-clamp-2 text-sm text-stone-500">{{ Str::limit($quoting->body, 160) }}</p>
                    @if ($quoting->isRestricted())
                        <p class="mt-1.5 text-xs font-medium text-amber-700">🔒 This reply will stay private to the same people who can see the quoted message.</p>
                    @endif
                </div>
            @endif

            <textarea name="body" rows="4" required placeholder="Add to the conversation…"
                      class="field">{{ old('body') }}</textarea>

            @unless ($thread->isPrivate() || ($quoting && $quoting->isRestricted()))
                <details class="rounded-lg border border-stone-200 bg-stone-50/60" @if ($errors->has('audience')) open @endif>
                    <summary class="cursor-pointer list-none px-4 py-2.5 text-sm font-medium text-amber-700">
                        🔒 Limit who can see this reply
                    </summary>
                    <div class="space-y-3 border-t border-stone-200 px-4 py-3">
                        <label class="flex items-center gap-2 text-sm font-medium text-stone-700">
                            <input type="checkbox" name="visibility" value="restricted"
                                   @checked(old('visibility') === 'restricted')
                                   class="rounded border-stone-300 text-pasture focus:ring-pasture">
                            Make this reply private — only the people I pick (and me) can see it
                        </label>

                        <fieldset class="grid gap-1.5 sm:grid-cols-2">
                            @forelse ($members as $member)
                                <label class="flex items-center gap-2 text-sm text-stone-600">
                                    <input type="checkbox" name="audience[]" value="{{ $member->id }}"
                                           @checked(collect(old('audience'))->contains($member->id))
                                           class="rounded border-stone-300 text-pasture focus:ring-pasture">
                                    {{ $member->name }}
                                </label>
                            @empty
                                <p class="text-sm text-stone-400">No other members to pick from yet.</p>
                            @endforelse
                        </fieldset>
                    </div>
                </details>
            @endunless

            <div class="flex flex-wrap items-center justify-between gap-3">
                <x-attachment-input />
                <button type="submit"
                        class="rounded-md bg-pasture px-4 py-2 text-sm font-medium text-white shadow-sm transition hover:brightness-110">
                    Post reply
                </button>
            </div>
        </form>
    </div>
</x-layouts.app>
