@props(['bag' => 'default'])

@php($bagErrors = $errors->getBag($bag))

@if ($bagErrors->isNotEmpty())
    <div {{ $attributes->merge(['class' => 'rounded-md border border-barn/30 bg-barn/10 px-3 py-2 text-sm text-barn']) }}>
        <ul class="list-inside list-disc">
            @foreach ($bagErrors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif
