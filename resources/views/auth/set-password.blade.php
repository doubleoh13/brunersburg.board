<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Set your password · {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-full items-center justify-center bg-corkboard px-4 py-12">
    <div class="w-full max-w-sm">
        <div class="paper relative rounded-md px-7 py-8">
            {{-- pushpin --}}
            <div class="absolute -top-3 left-1/2 h-6 w-6 -translate-x-1/2 rounded-full bg-barn shadow-md ring-2 ring-white/60"></div>

            <div class="mb-6 text-center">
                <div class="text-4xl">🐴</div>
                <h1 class="mt-2 text-xl font-semibold tracking-tight text-stone-800">Welcome to {{ config('app.name') }}</h1>
                <p class="mt-1 text-sm text-stone-500">Set a password to finish setting up your account.</p>
            </div>

            @if ($errors->any())
                <div class="mb-4 rounded-md border border-barn/30 bg-barn/10 px-3 py-2 text-sm text-barn">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('invite.store') }}" class="space-y-4">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">

                <div>
                    <label for="email" class="mb-1 block text-sm font-medium text-stone-700">Email</label>
                    <input id="email" name="email" type="email" value="{{ old('email', $email) }}"
                           required autofocus autocomplete="username"
                           class="w-full rounded-md border border-stone-300 bg-white px-3 py-2 text-sm shadow-sm outline-none transition focus:border-pasture focus:ring-2 focus:ring-pasture/30">
                </div>

                <div>
                    <label for="password" class="mb-1 block text-sm font-medium text-stone-700">Password</label>
                    <input id="password" name="password" type="password"
                           required autocomplete="new-password"
                           class="w-full rounded-md border border-stone-300 bg-white px-3 py-2 text-sm shadow-sm outline-none transition focus:border-pasture focus:ring-2 focus:ring-pasture/30">
                </div>

                <div>
                    <label for="password_confirmation" class="mb-1 block text-sm font-medium text-stone-700">Confirm password</label>
                    <input id="password_confirmation" name="password_confirmation" type="password"
                           required autocomplete="new-password"
                           class="w-full rounded-md border border-stone-300 bg-white px-3 py-2 text-sm shadow-sm outline-none transition focus:border-pasture focus:ring-2 focus:ring-pasture/30">
                </div>

                <button type="submit"
                        class="w-full rounded-md bg-pasture px-4 py-2.5 font-medium text-white shadow-sm transition hover:brightness-110 focus:ring-2 focus:ring-pasture/40">
                    Set password &amp; continue
                </button>
            </form>
        </div>

        <p class="mt-5 text-center text-xs text-stone-700/70">
            <a href="{{ route('login') }}" class="font-medium hover:underline">Already set up? Sign in</a>
        </p>
    </div>
</body>
</html>
