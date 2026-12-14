<?php

declare(strict_types=1);

use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Route;
use Tests\Fixtures\RefactorTools\PageRoutes\src\ShelfBooksPage;
use Tests\Fixtures\RefactorTools\PageRoutes\src\ShelfIndexPage;

Route::page('/shelves/{shelf}', ShelfIndexPage::class)->middleware(['guest', ThrottleRequests::class])->name('shelves.show');
Route::page(ShelfBooksPage::ROUTE, ShelfBooksPage::class)->name(ShelfBooksPage::route());

Route::post('/shelves', 'store')->name('shelves.store');
