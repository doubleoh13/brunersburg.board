<?php

use App\Http\Controllers\AttachmentController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\InvitationController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\PostController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReactionController;
use App\Http\Controllers\ThreadController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route(auth()->check() ? 'board' : 'login');
})->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'show'])->name('login');
    Route::post('/login', [AuthController::class, 'store']);

    Route::get('/forgot-password', [PasswordResetController::class, 'request'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'email'])->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'reset'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'update'])->name('password.update');

    Route::get('/set-password/{token}', [InvitationController::class, 'create'])->name('invite.setup');
    Route::post('/set-password', [InvitationController::class, 'store'])->name('invite.store');
});

Route::middleware('auth')->group(function () {
    Route::get('/board', [DashboardController::class, 'index'])->name('board');

    Route::get('profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password.update');

    Route::get('messages', [MessageController::class, 'index'])->name('messages.index');
    Route::get('messages/create', [MessageController::class, 'create'])->name('messages.create');
    Route::post('messages', [MessageController::class, 'store'])->name('messages.store');

    Route::get('boards/create', [CategoryController::class, 'create'])->name('boards.create');
    Route::post('boards', [CategoryController::class, 'store'])->name('boards.store');
    Route::get('boards/{board}', [CategoryController::class, 'show'])->name('boards.show');
    Route::get('boards/{board}/edit', [CategoryController::class, 'edit'])->name('boards.edit');
    Route::put('boards/{board}', [CategoryController::class, 'update'])->name('boards.update');
    Route::delete('boards/{board}', [CategoryController::class, 'destroy'])->name('boards.destroy');

    Route::get('boards/{board}/threads/create', [ThreadController::class, 'create'])->name('boards.threads.create');
    Route::post('boards/{board}/threads', [ThreadController::class, 'store'])->name('boards.threads.store');
    Route::get('threads/{thread}', [ThreadController::class, 'show'])->name('threads.show');
    Route::delete('threads/{thread}', [ThreadController::class, 'destroy'])->name('threads.destroy');

    Route::post('threads/{thread}/posts', [PostController::class, 'store'])->name('threads.posts.store');
    Route::get('posts/{post}/edit', [PostController::class, 'edit'])->name('posts.edit');
    Route::put('posts/{post}', [PostController::class, 'update'])->name('posts.update');
    Route::delete('posts/{post}', [PostController::class, 'destroy'])->name('posts.destroy');
    Route::post('posts/{post}/reactions', [ReactionController::class, 'toggle'])->name('posts.reactions.toggle');

    Route::get('attachments/{attachment}/download', [AttachmentController::class, 'download'])->name('attachments.download');
    Route::get('attachments/{attachment}', [AttachmentController::class, 'show'])->name('attachments.show');

    Route::post('/logout', [AuthController::class, 'destroy'])->name('logout');
});
