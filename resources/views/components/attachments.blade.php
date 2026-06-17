@props(['attachments'])

@if ($attachments->isNotEmpty())
    @php($images = $attachments->filter->isImage())
    @php($files = $attachments->reject->isImage())

    <div class="mt-4 space-y-3">
        @if ($images->isNotEmpty())
            <div class="flex flex-wrap gap-2">
                @foreach ($images as $image)
                    <a href="{{ route('attachments.show', $image) }}" target="_blank" rel="noopener"
                       class="block overflow-hidden rounded-md ring-1 ring-stone-200 transition hover:ring-pasture/50">
                        <img src="{{ route('attachments.show', $image) }}" alt="{{ $image->original_name }}"
                             loading="lazy" class="h-28 w-28 object-cover">
                    </a>
                @endforeach
            </div>
        @endif

        @foreach ($files as $file)
            <a href="{{ route('attachments.download', $file) }}"
               class="inline-flex items-center gap-2 rounded-md border border-stone-200 bg-stone-50 px-3 py-1.5 text-sm text-stone-600 transition hover:bg-stone-100">
                <span>📎</span>
                <span class="font-medium text-stone-700">{{ $file->original_name }}</span>
                <span class="text-xs text-stone-400">{{ $file->humanSize() }}</span>
            </a>
        @endforeach
    </div>
@endif
