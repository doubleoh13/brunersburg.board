<x-layouts.app :title="$board->name">
    <div class="mb-6 flex items-start justify-between gap-4">
        <div class="flex items-center gap-3">
            <x-board-tile :icon="$board->icon" :color="$board->color" class="h-12 w-12 text-2xl" />
            <div>
                <h1 class="text-2xl font-semibold tracking-tight text-stone-800">{{ $board->name }}</h1>
                <p class="mt-0.5 text-stone-500">{{ $board->description }}</p>
            </div>
        </div>
        <div class="flex shrink-0 items-center gap-2">
            <a href="{{ route('boards.edit', $board) }}"
               class="rounded-md border border-stone-300 px-3 py-2 text-sm font-medium text-stone-600 transition hover:bg-stone-50">
                Edit board
            </a>
            <a href="{{ route('boards.threads.create', $board) }}"
               class="rounded-md bg-pasture px-4 py-2 text-sm font-medium text-white shadow-sm transition hover:brightness-110">
                New thread
            </a>
        </div>
    </div>

    <div class="overflow-hidden rounded-lg border border-stone-200 bg-white shadow-sm">
        <div class="border-b border-stone-200 bg-stone-50 px-5 py-3">
            <h2 class="text-sm font-semibold uppercase tracking-wide text-stone-500">Threads</h2>
        </div>

        <ul class="divide-y divide-stone-100">
            @forelse ($threads as $thread)
                <li class="flex items-center gap-4 px-5 py-4 transition hover:bg-stone-50">
                    <div class="min-w-0 flex-1">
                        <a href="{{ route('threads.show', $thread) }}" class="font-semibold text-stone-800 hover:text-pasture">
                            {{ $thread->title }}
                        </a>
                        <p class="mt-0.5 text-xs text-stone-400">
                            started by {{ $thread->author->name }} · {{ $thread->created_at->diffForHumans() }}
                        </p>
                    </div>
                    @php($replies = max(0, $thread->posts_count - 1))
                    <div class="hidden shrink-0 text-right text-xs text-stone-400 sm:block">
                        <div class="font-medium text-stone-500">{{ $replies }} {{ Str::plural('reply', $replies) }}</div>
                        <div>last activity {{ $thread->last_posted_at->diffForHumans() }}</div>
                    </div>
                </li>
            @empty
                <li class="px-5 py-12 text-center text-stone-500">
                    No threads on this board yet.
                    <a href="{{ route('boards.threads.create', $board) }}" class="font-medium text-pasture hover:underline">Start the first one.</a>
                </li>
            @endforelse
        </ul>
    </div>

    @if ($threads->hasPages())
        <div class="mt-6">{{ $threads->links() }}</div>
    @endif

    <div class="mt-6">
        <a href="{{ route('board') }}" class="text-sm font-medium text-stone-500 transition hover:text-stone-700">
            ← Back to the board
        </a>
    </div>
</x-layouts.app>
