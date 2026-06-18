<x-layouts.app title="Profile">
    <div class="mb-6">
        <h1 class="text-2xl font-semibold tracking-tight text-stone-800">Your profile</h1>
        <p class="mt-0.5 text-stone-500">Update your details and password.</p>
    </div>

    <div class="max-w-2xl space-y-6">
        {{-- Name & email --}}
        <section class="rounded-lg border border-barn/30 bg-white p-5 shadow-sm">
            <h2 class="text-sm font-semibold text-stone-700">Details</h2>
            <p class="mb-4 text-sm text-stone-500">Your name and email address.</p>

            <x-form-errors bag="updateProfile" class="mb-4" />

            <form method="POST" action="{{ route('profile.update') }}" class="space-y-4">
                @csrf
                @method('PATCH')

                <div>
                    <label for="name" class="mb-1 block text-sm font-medium text-stone-700">Name</label>
                    <input id="name" name="name" type="text" value="{{ old('name', $user->name) }}"
                           required autocomplete="name"
                           class="w-full rounded-md border border-stone-300 bg-white px-3 py-2 text-sm shadow-sm outline-none transition focus:border-pasture focus:ring-2 focus:ring-pasture/30">
                </div>

                <div>
                    <label for="email" class="mb-1 block text-sm font-medium text-stone-700">Email</label>
                    <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}"
                           required autocomplete="email"
                           class="w-full rounded-md border border-stone-300 bg-white px-3 py-2 text-sm shadow-sm outline-none transition focus:border-pasture focus:ring-2 focus:ring-pasture/30">
                </div>

                <button type="submit"
                        class="rounded-md bg-pasture px-4 py-2 text-sm font-medium text-white shadow-sm transition hover:brightness-110 focus:ring-2 focus:ring-pasture/40">
                    Save details
                </button>
            </form>
        </section>

        {{-- Password --}}
        <section class="rounded-lg border border-barn/30 bg-white p-5 shadow-sm">
            <h2 class="text-sm font-semibold text-stone-700">Password</h2>
            <p class="mb-4 text-sm text-stone-500">Use a long password you don't use anywhere else.</p>

            <x-form-errors bag="updatePassword" class="mb-4" />

            <form method="POST" action="{{ route('profile.password.update') }}" class="space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <label for="current_password" class="mb-1 block text-sm font-medium text-stone-700">Current password</label>
                    <input id="current_password" name="current_password" type="password"
                           required autocomplete="current-password"
                           class="w-full rounded-md border border-stone-300 bg-white px-3 py-2 text-sm shadow-sm outline-none transition focus:border-pasture focus:ring-2 focus:ring-pasture/30">
                </div>

                <div>
                    <label for="new_password" class="mb-1 block text-sm font-medium text-stone-700">New password</label>
                    <input id="new_password" name="password" type="password"
                           required autocomplete="new-password"
                           class="w-full rounded-md border border-stone-300 bg-white px-3 py-2 text-sm shadow-sm outline-none transition focus:border-pasture focus:ring-2 focus:ring-pasture/30">
                </div>

                <div>
                    <label for="password_confirmation" class="mb-1 block text-sm font-medium text-stone-700">Confirm new password</label>
                    <input id="password_confirmation" name="password_confirmation" type="password"
                           required autocomplete="new-password"
                           class="w-full rounded-md border border-stone-300 bg-white px-3 py-2 text-sm shadow-sm outline-none transition focus:border-pasture focus:ring-2 focus:ring-pasture/30">
                </div>

                <button type="submit"
                        class="rounded-md bg-pasture px-4 py-2 text-sm font-medium text-white shadow-sm transition hover:brightness-110 focus:ring-2 focus:ring-pasture/40">
                    Change password
                </button>
            </form>
        </section>
    </div>
</x-layouts.app>
