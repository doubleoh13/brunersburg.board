<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'The Board' }} · {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full bg-stone-100 text-stone-800 antialiased">
    <div class="min-h-full">
        <header class="border-b-4 border-barn bg-pasture text-white shadow-sm">
            <div class="mx-auto flex max-w-6xl items-center justify-between gap-4 px-4 py-3">
                <a href="{{ route('board') }}" class="flex items-center gap-2 font-semibold tracking-tight">
                    <span class="text-2xl">🐴</span>
                    <span class="text-lg">{{ config('app.name') }}</span>
                </a>

                <nav class="flex items-center gap-4 text-sm">
                    <a href="{{ route('board') }}" class="font-medium text-white/90 transition hover:text-white">
                        The Board
                    </a>
                    <a href="{{ route('messages.index') }}" class="font-medium text-white/90 transition hover:text-white">
                        Messages
                    </a>
                    <span class="hidden text-white/40 sm:inline">|</span>
                    <a href="{{ route('profile.edit') }}" class="hidden font-medium text-white/80 transition hover:text-white sm:inline">{{ auth()->user()->name }}</a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit"
                                class="rounded-md bg-white/15 px-3 py-1.5 font-medium text-white transition hover:bg-white/25">
                            Sign out
                        </button>
                    </form>
                </nav>
            </div>
        </header>

        <main class="mx-auto max-w-6xl px-4 py-8">
            @if (session('status'))
                <div class="mb-6 rounded-md border border-pasture/30 bg-pasture/10 px-4 py-3 text-sm font-medium text-pasture">
                    {{ session('status') }}
                </div>
            @endif

            {{ $slot }}
        </main>

        <footer class="mx-auto max-w-6xl px-4 py-8 text-center text-xs text-stone-500">
            Brunersburg Farm · internal board · members only
        </footer>
    </div>
</body>
</html>
