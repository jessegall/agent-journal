<?php

declare(strict_types=1);

use Domain\Comments\Http\Controllers\CommentLocationController;
use Domain\Comments\Http\Controllers\ListCommentsController;
use Domain\Comments\Http\Controllers\PostCommentController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', 'journal.user'])->prefix('comments')->name('comments.')->group(function (): void {
    Route::post('post', PostCommentController::class)->name('post');
    Route::get('list', ListCommentsController::class)->name('list');
    Route::get('location', CommentLocationController::class)->name('location');
});
