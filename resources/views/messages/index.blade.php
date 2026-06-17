<x-layouts.app title="Messages">
    <div class="mb-6 flex items-start justify-between gap-4">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-stone-800">Messages</h1>
            <p class="mt-0.5 text-stone-500">Your private conversations.</p>
        </div>
        <a href="{{ route('messages.create') }}"
           class="shrink-0 rounded-md bg-pasture px-4 py-2 text-sm font-medium text-white shadow-sm transition hover:brightness-110">
            New message
        </a>
    </div>

    <div class="overflow-hidden rounded-lg border border-stone-200 bg-white shadow-sm">
        <ul class="divide-y divide-stone-100">
            @forelse ($threads as $thread)
                @php($others = $thread->participants->where('id', '!=', auth()->id()))
                <li>
                    <a href="{{ route('threads.show', $thread) }}"
                       class="flex items-center gap-4 px-5 py-4 transition hover:bg-stone-50">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-amber-100 text-lg">🔒</span>
                        <div class="min-w-0 flex-1">
                            <h3 class="truncate font-semibold text-stone-800">{{ $thread->title }}</h3>
                            <p class="truncate text-sm text-stone-500">
                                {{ $others->pluck('name')->join(', ', ' and ') ?: 'Just you' }}
                            </p>
                        </div>
                        <div class="hidden shrink-0 text-right text-xs text-stone-400 sm:block">
                            {{ $thread->last_posted_at->diffForHumans() }}
                        </div>
                    </a>
                </li>
            @empty
                <li class="px-5 py-12 text-center text-stone-500">
                    No messages yet.
                    <a href="{{ route('messages.create') }}" class="font-medium text-pasture hover:underline">Start a conversation.</a>
                </li>
            @endforelse
        </ul>
    </div>

    @if ($threads->hasPages())
        <div class="mt-6">{{ $threads->links() }}</div>
    @endif
</x-layouts.app>
