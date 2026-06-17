@props(['post'])

@php
    $grouped = $post->reactions->groupBy('emoji');
    $mine = $post->reactions->where('user_id', auth()->id())->pluck('emoji')->all();
@endphp

<form method="POST" action="{{ route('posts.reactions.toggle', $post) }}" class="mt-4 flex flex-wrap items-center gap-1.5">
    @csrf
    @foreach (\App\Models\Reaction::EMOJIS as $emoji)
        @php($count = $grouped->has($emoji) ? $grouped[$emoji]->count() : 0)
        @php($reacted = in_array($emoji, $mine, true))
        <button type="submit" name="emoji" value="{{ $emoji }}"
                title="{{ $reacted ? 'Remove reaction' : 'React' }}"
                class="inline-flex items-center gap-1 rounded-full border px-2 py-0.5 text-sm leading-6 transition {{ $reacted ? 'border-pasture/40 bg-pasture/10 text-pasture' : 'border-stone-200 bg-white text-stone-500 hover:bg-stone-50' }}">
            <span>{{ $emoji }}</span>
            @if ($count > 0)
                <span class="text-xs font-semibold tabular-nums">{{ $count }}</span>
            @endif
        </button>
    @endforeach
</form>
