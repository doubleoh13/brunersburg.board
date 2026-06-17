<x-layouts.app title="New Message">
    <div class="mb-6">
        <h1 class="text-2xl font-semibold tracking-tight text-stone-800">New message</h1>
        <p class="mt-0.5 text-stone-500">Start a private conversation. Only the people you pick can see it.</p>
    </div>

    <div class="max-w-2xl rounded-lg border border-stone-200 bg-white p-6 shadow-sm">
        <x-form-errors class="mb-5" />

        <form method="POST" action="{{ route('messages.store') }}" enctype="multipart/form-data" class="space-y-5">
            @csrf

            <div>
                <span class="mb-1 block text-sm font-medium text-stone-700">To</span>
                <fieldset class="grid gap-1.5 rounded-lg border border-stone-200 bg-stone-50/60 p-3 sm:grid-cols-2">
                    @forelse ($members as $member)
                        <label class="flex items-center gap-2 text-sm text-stone-600">
                            <input type="checkbox" name="recipients[]" value="{{ $member->id }}"
                                   @checked(collect(old('recipients'))->contains($member->id))
                                   class="rounded border-stone-300 text-pasture focus:ring-pasture">
                            {{ $member->name }}
                        </label>
                    @empty
                        <p class="text-sm text-stone-400">There are no other members to message yet.</p>
                    @endforelse
                </fieldset>
            </div>

            <div>
                <label for="title" class="mb-1 block text-sm font-medium text-stone-700">
                    Subject <span class="font-normal text-stone-400">(optional)</span>
                </label>
                <input id="title" name="title" type="text" value="{{ old('title') }}"
                       maxlength="160" class="field">
            </div>

            <div>
                <label for="body" class="mb-1 block text-sm font-medium text-stone-700">Message</label>
                <textarea id="body" name="body" rows="8" required
                          placeholder="Write your message…"
                          class="field">{{ old('body') }}</textarea>
            </div>

            <div>
                <x-attachment-input />
                <p class="mt-1 text-xs text-stone-400">{{ \App\Models\Attachment::uploadHint() }}</p>
            </div>

            <div class="flex items-center justify-end gap-3 border-t border-stone-100 pt-5">
                <a href="{{ route('messages.index') }}" class="text-sm font-medium text-stone-500 transition hover:text-stone-700">
                    Cancel
                </a>
                <button type="submit"
                        class="rounded-md bg-pasture px-4 py-2 text-sm font-medium text-white shadow-sm transition hover:brightness-110">
                    Send message
                </button>
            </div>
        </form>
    </div>
</x-layouts.app>
