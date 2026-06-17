<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCategoryRequest;
use App\Http\Requests\UpdateCategoryRequest;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CategoryController extends Controller
{
    /**
     * Show a board and its threads.
     */
    public function show(Request $request, Category $board): View
    {
        $threads = $board->threads()
            ->with('author')
            ->withCount(['posts as posts_count' => fn ($query) => $query->visibleTo($request->user())])
            ->paginate(20);

        return view('boards.show', [
            'board' => $board,
            'threads' => $threads,
        ]);
    }

    /**
     * Show the new-board form.
     */
    public function create(): View
    {
        return view('boards.create', [
            'board' => new Category(['color' => 'emerald']),
        ]);
    }

    /**
     * Create a new board.
     */
    public function store(StoreCategoryRequest $request): RedirectResponse
    {
        $board = Category::query()->create($request->validated());

        return redirect()
            ->route('boards.show', $board)
            ->with('status', 'Board created.');
    }

    /**
     * Show the edit form for a board.
     */
    public function edit(Category $board): View
    {
        return view('boards.edit', [
            'board' => $board,
        ]);
    }

    /**
     * Update a board.
     */
    public function update(UpdateCategoryRequest $request, Category $board): RedirectResponse
    {
        $board->update($request->validated());

        return redirect()
            ->route('boards.show', $board)
            ->with('status', 'Board updated.');
    }

    /**
     * Delete a board along with its threads.
     */
    public function destroy(Category $board): RedirectResponse
    {
        // Delete threads through the model so their posts and attachments are
        // cleaned up rather than orphaned by a database-level cascade.
        $board->threads()->get()->each->delete();
        $board->delete();

        return redirect()
            ->route('board')
            ->with('status', 'Board deleted.');
    }
}
