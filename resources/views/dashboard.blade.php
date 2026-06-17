<x-layouts.app title="The Board">
    <div class="mb-8">
        <h1 class="text-2xl font-semibold tracking-tight text-stone-800">Welcome back, {{ auth()->user()->name }}</h1>
        <p class="mt-1 text-stone-500">Here's what's posted on the Brunersburg board.</p>
    </div>

    {{-- Board listing --}}
    <div class="overflow-hidden rounded-lg border border-stone-200 bg-white shadow-sm">
        <div class="flex items-center justify-between gap-4 border-b border-stone-200 bg-stone-50 px-5 py-3">
            <h2 class="text-sm font-semibold uppercase tracking-wide text-stone-500">Boards</h2>
            <a href="{{ route('boards.create') }}"
               class="rounded-md bg-pasture px-3 py-1.5 text-xs font-medium text-white shadow-sm transition hover:brightness-110">
                New board
            </a>
        </div>

        <ul class="divide-y divide-stone-100">
            @forelse ($categories as $category)
                <li>
                    <a href="{{ route('boards.show', $category) }}"
                       class="flex items-center gap-4 px-5 py-4 transition hover:bg-stone-50">
                        <x-board-tile :icon="$category->icon" :color="$category->color" class="h-12 w-12 shrink-0 text-2xl" />
                        <div class="min-w-0 flex-1">
                            <h3 class="font-semibold text-stone-800">{{ $category->name }}</h3>
                            <p class="truncate text-sm text-stone-500">{{ $category->description }}</p>
                        </div>
                        <div class="hidden text-right text-xs text-stone-400 sm:block">
                            <div class="font-medium text-stone-500">{{ $category->threads_count }} {{ Str::plural('thread', $category->threads_count) }}</div>
                        </div>
                    </a>
                </li>
            @empty
                <li class="px-5 py-10 text-center text-stone-500">
                    No boards yet.
                    <a href="{{ route('boards.create') }}" class="font-medium text-pasture hover:underline">Create the first one.</a>
                </li>
            @endforelse
        </ul>
    </div>
</x-layouts.app>
