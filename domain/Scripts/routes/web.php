<?php

declare(strict_types=1);

use Domain\Scripts\Http\Pages\ScriptShowPage;
use Domain\Scripts\Http\Pages\ScriptsIndexPage;
use Illuminate\Support\Facades\Route;

Route::get('/scripts', ScriptsIndexPage::class)->name('scripts.index');
Route::get('/scripts/{script}', ScriptShowPage::class)->name('scripts.show');
