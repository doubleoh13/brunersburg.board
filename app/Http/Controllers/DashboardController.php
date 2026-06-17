<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Show the board dashboard.
     */
    public function index(): View
    {
        return view('dashboard', [
            'categories' => Category::query()->withCount('threads')->get(),
        ]);
    }
}
