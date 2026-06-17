<x-layouts.app title="New Thread">
    <div class="mb-6 flex items-center gap-3">
        <x-board-tile :icon="$board->icon" :color="$board->color" class="h-10 w-10 text-lg" />
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-stone-800">New thread</h1>
            <p class="mt-0.5 text-stone-500">Posting to <span class="font-medium text-stone-600">{{ $board->name }}</span></p>
        </div>
    </div>

    <div class="max-w-2xl rounded-lg border border-stone-200 bg-white p-6 shadow-sm">
        <x-form-errors class="mb-5" />

        <form method="POST" action="{{ route('boards.threads.store', $board) }}" enctype="multipart/form-data" class="space-y-5">
            @csrf

            <div>
                <label for="title" class="mb-1 block text-sm font-medium text-stone-700">Title</label>
                <input id="title" name="title" type="text" value="{{ old('title') }}" required autofocus
                       maxlength="160" class="field">
            </div>

            <div>
                <label for="body" class="mb-1 block text-sm font-medium text-stone-700">Post</label>
                <textarea id="body" name="body" rows="10" required
                          placeholder="Say what's going on…"
                          class="field">{{ old('body') }}</textarea>
            </div>

            <div>
                <x-attachment-input />
                <p class="mt-1 text-xs text-stone-400">{{ \App\Models\Attachment::uploadHint() }}</p>
            </div>

            <div class="flex items-center justify-end gap-3 border-t border-stone-100 pt-5">
                <a href="{{ route('boards.show', $board) }}" class="text-sm font-medium text-stone-500 transition hover:text-stone-700">
                    Cancel
                </a>
                <button type="submit"
                        class="rounded-md bg-pasture px-4 py-2 text-sm font-medium text-white shadow-sm transition hover:brightness-110">
                    Post thread
                </button>
            </div>
        </form>
    </div>
</x-layouts.app>
