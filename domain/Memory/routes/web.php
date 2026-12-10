<?php

declare(strict_types=1);

use Domain\Memory\Http\Pages\MemoryIndexPage;
use Domain\Memory\Http\Pages\MemoryShowPage;
use Illuminate\Support\Facades\Route;

Route::get('/memories', MemoryIndexPage::class)->name('memories.index');
Route::get('/memories/{memory}', MemoryShowPage::class)->name('memories.show');
