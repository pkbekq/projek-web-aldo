<?php

use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\CommentController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\PhotoController;
use App\Http\Controllers\GalleryController;
use App\Http\Controllers\PhotoCommentController;
use App\Http\Controllers\PhotoLikeController;
use Illuminate\Support\Facades\Route;

// ---------- Halaman publik (tanpa login) ----------
Route::get('/', [GalleryController::class, 'index'])->name('home');

Route::get('photos/{photo}/comments', [PhotoCommentController::class, 'index'])
    ->name('photos.comments.index');

Route::post('photos/{photo}/comments', [PhotoCommentController::class, 'store'])
    ->middleware('throttle:5,1')
    ->name('photos.comments.store');

Route::post('photos/{photo}/like', [PhotoLikeController::class, 'store'])
    ->middleware('throttle:30,1')
    ->name('photos.like');

// ---------- Panel admin (wajib login + is_admin) ----------
Route::middleware(['auth', 'admin'])
    ->get('dashboard', DashboardController::class)
    ->name('dashboard');

Route::middleware(['auth', 'admin'])
    ->prefix('dashboard')
    ->name('admin.')
    ->group(function () {
        Route::get('photos', [PhotoController::class, 'index'])->name('photos.index');
        Route::post('photos', [PhotoController::class, 'store'])->name('photos.store');
        Route::patch('photos/{photo}', [PhotoController::class, 'update'])->name('photos.update');
        Route::delete('photos/{photo}', [PhotoController::class, 'destroy'])->name('photos.destroy');

        Route::get('categories', [CategoryController::class, 'index'])->name('categories.index');
        Route::post('categories', [CategoryController::class, 'store'])->name('categories.store');
        Route::patch('categories/{category}', [CategoryController::class, 'update'])->name('categories.update');
        Route::delete('categories/{category}', [CategoryController::class, 'destroy'])->name('categories.destroy');

        Route::get('comments', [CommentController::class, 'index'])->name('comments.index');
        Route::delete('comments/{comment}', [CommentController::class, 'destroy'])->name('comments.destroy');
    });

require __DIR__.'/settings.php';
