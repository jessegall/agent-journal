<?php

declare(strict_types=1);

use Domain\Memory\Http\Controllers\CreateMemoryController;
use Domain\Memory\Http\Pages\MemoryIndexPage;
use Domain\Memory\Http\Pages\MemoryShowPage;
use Illuminate\Support\Facades\Route;

Route::page('/memories', MemoryIndexPage::class)->name('memories.index');
Route::page('/memories/{memory}', MemoryShowPage::class)->name('memories.show');
Route::post('/memories', CreateMemoryController::class)->name('memories.store');
