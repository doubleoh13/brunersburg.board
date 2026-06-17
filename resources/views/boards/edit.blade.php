<x-layouts.app title="Edit Board">
    <div class="mb-6 flex items-center gap-3">
        <x-board-tile :icon="$board->icon" :color="$board->color" class="h-10 w-10 text-lg" />
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-stone-800">Edit board</h1>
            <p class="mt-0.5 text-stone-500">Updating <span class="font-medium text-stone-600">{{ $board->name }}</span></p>
        </div>
    </div>

    @include('boards._form', [
        'action' => route('boards.update', $board),
        'method' => 'PUT',
        'submit' => 'Save changes',
    ])

    <div class="mt-6 max-w-2xl rounded-lg border border-barn/30 bg-white p-5 shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-sm font-semibold text-stone-700">Delete this board</h2>
                <p class="text-sm text-stone-500">Removes the board and every thread on it. This cannot be undone.</p>
            </div>
            <form method="POST" action="{{ route('boards.destroy', $board) }}"
                  onsubmit="return confirm('Delete this board and all of its threads? This cannot be undone.');">
                @csrf
                @method('DELETE')
                <button type="submit"
                        class="shrink-0 rounded-md border border-barn/30 px-3 py-2 text-sm font-medium text-barn transition hover:bg-barn/10">
                    Delete board
                </button>
            </form>
        </div>
    </div>
</x-layouts.app>
