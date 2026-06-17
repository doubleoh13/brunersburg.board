<x-layouts.app title="Edit Post">

    <div class="mb-6">
        <h1 class="text-2xl font-semibold tracking-tight text-stone-800">Edit post</h1>
        <p class="mt-0.5 text-stone-500">
            In <a href="{{ route('threads.show', $post->thread) }}" class="font-medium text-pasture hover:underline">{{ $post->thread->title }}</a>
        </p>
    </div>

    <div class="max-w-2xl rounded-lg border border-stone-200 bg-white p-6 shadow-sm">
        @error('body')
            <div class="mb-4 rounded-md border border-barn/30 bg-barn/10 px-3 py-2 text-sm text-barn">{{ $message }}</div>
        @enderror

        <form method="POST" action="{{ route('posts.update', $post) }}" enctype="multipart/form-data" class="space-y-5">
            @csrf
            @method('PUT')

            <div>
                <label for="body" class="mb-1 block text-sm font-medium text-stone-700">Message</label>
                <textarea id="body" name="body" rows="10" required autofocus
                          class="field">{{ old('body', $post->body) }}</textarea>
            </div>

            @if ($post->attachments->isNotEmpty())
                <div>
                    <p class="mb-2 text-sm font-medium text-stone-700">Current attachments</p>
                    <ul class="space-y-2">
                        @foreach ($post->attachments as $attachment)
                            <li class="flex items-center gap-3 rounded-md border border-stone-200 px-3 py-2">
                                @if ($attachment->isImage())
                                    <img src="{{ route('attachments.show', $attachment) }}" alt=""
                                         class="h-10 w-10 shrink-0 rounded object-cover ring-1 ring-stone-200">
                                @else
                                    <span class="text-lg">📎</span>
                                @endif
                                <span class="min-w-0 flex-1 truncate text-sm text-stone-600">{{ $attachment->original_name }}</span>
                                <span class="text-xs text-stone-400">{{ $attachment->humanSize() }}</span>
                                <label class="flex items-center gap-1.5 text-xs font-medium text-barn">
                                    <input type="checkbox" name="remove[]" value="{{ $attachment->id }}"
                                           class="rounded border-stone-300 text-barn focus:ring-barn/30">
                                    Remove
                                </label>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div>
                <x-attachment-input label="Add more files" />
                <p class="mt-1 text-xs text-stone-400">{{ \App\Models\Attachment::uploadHint() }}</p>
            </div>

            <div class="flex items-center justify-end gap-3 border-t border-stone-100 pt-5">
                <a href="{{ route('threads.show', $post->thread) }}" class="text-sm font-medium text-stone-500 transition hover:text-stone-700">
                    Cancel
                </a>
                <button type="submit"
                        class="rounded-md bg-pasture px-4 py-2 text-sm font-medium text-white shadow-sm transition hover:brightness-110">
                    Save changes
                </button>
            </div>
        </form>
    </div>
</x-layouts.app>
