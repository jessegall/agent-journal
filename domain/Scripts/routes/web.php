<?php

declare(strict_types=1);

use Domain\Scripts\Http\Controllers\ClearAgentStoreController;
use Domain\Scripts\Http\Controllers\ClearScriptStoreController;
use Domain\Scripts\Http\Controllers\ClearSharedStoreValueController;
use Domain\Scripts\Http\Controllers\ClearUserStoreController;
use Domain\Scripts\Http\Controllers\CreateScriptController;
use Domain\Scripts\Http\Controllers\FormatScriptController;
use Domain\Scripts\Http\Controllers\NewScriptController;
use Domain\Scripts\Http\Controllers\RepeatScriptTestRunController;
use Domain\Scripts\Http\Controllers\ScriptCompilationController;
use Domain\Scripts\Http\Controllers\UpdateScriptController;
use Illuminate\Foundation\Http\Middleware\ConvertEmptyStringsToNull;
use Illuminate\Foundation\Http\Middleware\TrimStrings;
use Illuminate\Support\Facades\Route;

Route::post('/scripts', CreateScriptController::class)->name('scripts.create');
Route::post('/scripts/new', NewScriptController::class)->name('scripts.new');
Route::post('/scripts/compile', ScriptCompilationController::class)->name('scripts.compile');
Route::post('/scripts/{script}/format', FormatScriptController::class)->name('scripts.format');
Route::post('/scripts/{script}/store/clear', ClearScriptStoreController::class)->name('scripts.store.clear');
Route::post('/scripts/{script}/store/{storeValue}/clear', ClearSharedStoreValueController::class)->name('scripts.store.clear-shared');
Route::post('/agents/{agent}/store/clear', ClearAgentStoreController::class)->name('agents.store.clear');
Route::post('/settings/store/clear', ClearUserStoreController::class)->name('settings.store.clear');
// The text of a script is kept as it is typed, its last empty line included.
Route::post('/scripts/{script}', UpdateScriptController::class)
    ->withoutMiddleware([TrimStrings::class, ConvertEmptyStringsToNull::class])
    ->name('scripts.update');
Route::post('/scripts/{script}/test-runs', RepeatScriptTestRunController::class)->name('scripts.test-runs.store');
