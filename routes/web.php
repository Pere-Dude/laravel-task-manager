<?php

use App\Http\Controllers\Admin\InvitationController;
use App\Http\Controllers\Admin\TaskTrashController;
use App\Http\Controllers\Admin\UserRoleController;
use App\Http\Controllers\Admin\UserStatusController;
use App\Http\Controllers\CommentController;
use App\Http\Controllers\CommentThreadController;
use App\Http\Controllers\InvitationAcceptController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ObserverController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\TaskHistoryController;
use App\Http\Controllers\TaskStatusController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('/users', [UserController::class, 'index'])->name('users.index');

    Route::get('/tasks', [TaskController::class, 'index'])->name('tasks.index');
    Route::get('/tasks/create', [TaskController::class, 'create'])->name('tasks.create');
    Route::post('/tasks', [TaskController::class, 'store'])->middleware('throttle:20,1')->name('tasks.store');
    Route::get('/tasks/{task}', [TaskController::class, 'show'])->name('tasks.show');
    Route::get('/tasks/{task}/edit', [TaskController::class, 'edit'])->name('tasks.edit');
    Route::put('/tasks/{task}', [TaskController::class, 'update'])->name('tasks.update');
    Route::patch('/tasks/{task}/status', [TaskStatusController::class, 'update'])->middleware('throttle:20,1')->name('tasks.status.update');

    Route::delete('/tasks/{task}', [TaskController::class, 'destroy'])->name('tasks.destroy');

    Route::post('/tasks/{task}/observers', [ObserverController::class, 'store'])->name('tasks.observers.store');
    Route::delete('/tasks/{task}/observers/{user}', [ObserverController::class, 'destroy'])->name('tasks.observers.destroy');

    Route::post('/tasks/{task}/comments', [CommentController::class, 'store'])->middleware('throttle:10,1')->name('comments.store');
    Route::delete('/comments/{comment}', [CommentController::class, 'destroy'])->name('comments.destroy');
    Route::get('/comments/{comment}/thread', [CommentThreadController::class, 'show'])->name('comments.thread');
    Route::post('/comments/{comment}/thread', [CommentThreadController::class, 'store'])->name('comments.thread.store');

    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::patch('/notifications/{notification}', [NotificationController::class, 'markAsRead'])->name('notifications.read');
    Route::post('/notifications/mark-all-read', [NotificationController::class, 'markAllAsRead'])->name('notifications.readAll');

    Route::get('/tasks/{task}/history', [TaskHistoryController::class, 'index'])->name('tasks.history');
});

// Публичные (гость)
Route::get('/invitations/{token}', [InvitationAcceptController::class, 'show'])->name('invitations.accept.show');
Route::post('/invitations/{token}', [InvitationAcceptController::class, 'store'])->name('invitations.accept.store');

Route::middleware(['auth', 'password.confirm'])->prefix('admin')->name('admin.')->group(function () {
    Route::resource('invitations', InvitationController::class)
        ->only(['index', 'create', 'store', 'destroy']);

    Route::patch('/users/{user}/role', [UserRoleController::class, 'update'])
        ->name('users.role.update');
    Route::patch('/users/{user}/status', [UserStatusController::class, 'update'])
        ->name('users.status.update');

    Route::get('/tasks/trash', [TaskTrashController::class, 'index'])->name('tasks.trash');
    Route::post('/tasks/{task}/restore', [TaskTrashController::class, 'restore'])->withTrashed()->name('tasks.restore');
});

Route::post('/locale/{locale}', [LocaleController::class, 'update'])
    ->middleware('auth')
    ->name('locale.update');

require __DIR__.'/auth.php';
