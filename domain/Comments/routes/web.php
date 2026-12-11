<?php

declare(strict_types=1);

use Domain\Comments\Http\Controllers\CreateCommentController;
use Domain\Comments\Http\Pages\CommentShowPage;
use Domain\Comments\Http\Pages\CommentsIndexPage;
use Illuminate\Support\Facades\Route;

Route::page('/comments', CommentsIndexPage::class)->name('comments.index');
Route::page('/comments/{comment}', CommentShowPage::class)->name('comments.show');
Route::post('/comments', CreateCommentController::class)->name('comments.store');
