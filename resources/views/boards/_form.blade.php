{{--
    Shared board create/edit form.

    Expects:
    - $board   App\Models\Category   the board being created or edited
    - $action  string                the form action URL
    - $method  string                'POST' or 'PUT'
    - $submit  string                the submit button label
--}}
<div class="max-w-2xl rounded-lg border border-stone-200 bg-white p-6 shadow-sm">
    <x-form-errors class="mb-5" />

    <form method="POST" action="{{ $action }}" class="space-y-5">
        @csrf
        @if ($method !== 'POST')
            @method($method)
        @endif

        <div>
            <label for="name" class="mb-1 block text-sm font-medium text-stone-700">Name</label>
            <input id="name" name="name" type="text" value="{{ old('name', $board->name) }}" required autofocus
                   maxlength="80" class="field">
        </div>

        <div>
            <label for="description" class="mb-1 block text-sm font-medium text-stone-700">
                Description <span class="font-normal text-stone-400">(optional)</span>
            </label>
            <input id="description" name="description" type="text" value="{{ old('description', $board->description) }}"
                   maxlength="255" placeholder="A short line about what goes here." class="field">
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="icon" class="mb-1 block text-sm font-medium text-stone-700">
                    Icon <span class="font-normal text-stone-400">(emoji)</span>
                </label>
                <input id="icon" name="icon" type="text" value="{{ old('icon', $board->icon) }}"
                       maxlength="16" placeholder="📋" class="field">
            </div>
            <div>
                <label for="color" class="mb-1 block text-sm font-medium text-stone-700">Color</label>
                <select id="color" name="color" class="field">
                    @foreach (\App\Models\Category::COLORS as $color)
                        <option value="{{ $color }}" @selected(old('color', $board->color) === $color)>{{ ucfirst($color) }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div>
            <label for="position" class="mb-1 block text-sm font-medium text-stone-700">
                Position <span class="font-normal text-stone-400">(lower shows first)</span>
            </label>
            <input id="position" name="position" type="number" min="0" max="9999"
                   value="{{ old('position', $board->position ?? 0) }}" class="field sm:max-w-32">
        </div>

        <div class="flex items-center justify-end gap-3 border-t border-stone-100 pt-5">
            <a href="{{ $board->exists ? route('boards.show', $board) : route('board') }}"
               class="text-sm font-medium text-stone-500 transition hover:text-stone-700">
                Cancel
            </a>
            <button type="submit"
                    class="rounded-md bg-pasture px-4 py-2 text-sm font-medium text-white shadow-sm transition hover:brightness-110">
                {{ $submit }}
            </button>
        </div>
    </form>
</div>
