<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;

Route::get('/bookmarks', static fn () => response()->noContent())->name('bookmarks.index');
Route::get('/bookmarks/{bookmark}', static fn () => response()->noContent())->name('bookmarks.show');
