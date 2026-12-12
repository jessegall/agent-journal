<?php

declare(strict_types=1);

use Domain\Scripts\Http\Controllers\CreateScriptController;
use Domain\Scripts\Http\Controllers\CreateScriptRevisionController;
use Domain\Scripts\Http\Controllers\RepeatScriptTestRunController;
use Domain\Scripts\Http\Controllers\UpdateScriptController;
use Domain\Scripts\Http\Pages\ScriptCompilationPage;
use Domain\Scripts\Http\Pages\ScriptsIndexPage;
use Domain\Scripts\Http\Pages\ScriptTestPage;
use Illuminate\Foundation\Http\Middleware\ConvertEmptyStringsToNull;
use Illuminate\Foundation\Http\Middleware\TrimStrings;
use Illuminate\Support\Facades\Route;

Route::page('/scripts', ScriptsIndexPage::class)->name('scripts.index');
Route::page(ScriptCompilationPage::ROUTE, ScriptCompilationPage::class)->name('scripts.show');
Route::page(ScriptTestPage::ROUTE, ScriptTestPage::class)->name('scripts.test');
// The text of a script is kept as it is typed, its last empty line included.
Route::post('/scripts/{script}', UpdateScriptController::class)
    ->withoutMiddleware([TrimStrings::class, ConvertEmptyStringsToNull::class])
    ->name('scripts.update');
Route::post('/scripts', CreateScriptController::class)->name('scripts.store');
Route::post('/scripts/{script}/revisions', CreateScriptRevisionController::class)->name('scripts.revisions.store');
Route::post('/scripts/{script}/test-runs', RepeatScriptTestRunController::class)->name('scripts.test-runs.store');
