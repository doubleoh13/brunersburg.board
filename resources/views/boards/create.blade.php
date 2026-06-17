<x-layouts.app title="New Board">
    <div class="mb-6">
        <h1 class="text-2xl font-semibold tracking-tight text-stone-800">New board</h1>
        <p class="mt-0.5 text-stone-500">Add a board to the Brunersburg index.</p>
    </div>

    @include('boards._form', [
        'action' => route('boards.store'),
        'method' => 'POST',
        'submit' => 'Create board',
    ])
</x-layouts.app>
