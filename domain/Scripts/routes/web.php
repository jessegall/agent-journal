<?php

declare(strict_types=1);

use Domain\Scripts\Http\Controllers\CreateScriptController;
use Domain\Scripts\Http\Controllers\UpdateScriptController;
use Domain\Scripts\Http\Pages\ScriptShowPage;
use Domain\Scripts\Http\Pages\ScriptsIndexPage;
use Illuminate\Support\Facades\Route;

Route::page('/scripts', ScriptsIndexPage::class)->name('scripts.index');
Route::page('/scripts/{script}', ScriptShowPage::class)->name('scripts.show');
Route::post('/scripts/{script}', UpdateScriptController::class)->name('scripts.update');
Route::post('/scripts', CreateScriptController::class)->name('scripts.store');
