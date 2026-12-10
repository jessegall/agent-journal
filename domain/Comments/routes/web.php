<?php

declare(strict_types=1);

use Domain\Comments\Http\Pages\CommentShowPage;
use Domain\Comments\Http\Pages\CommentsIndexPage;
use Illuminate\Support\Facades\Route;

Route::get('/comments', CommentsIndexPage::class)->name('comments.index');
Route::get('/comments/{comment}', CommentShowPage::class)->name('comments.show');
