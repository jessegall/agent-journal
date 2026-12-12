<?php

declare(strict_types=1);

use Domain\Scripts\Http\Controllers\CreateScriptController;
use Domain\Scripts\Http\Controllers\CreateScriptRevisionController;
use Domain\Scripts\Http\Controllers\RepeatScriptTestRunController;
use Domain\Scripts\Http\Controllers\UpdateScriptController;
use Domain\Scripts\Http\Pages\ScriptShowPage;
use Domain\Scripts\Http\Pages\ScriptsIndexPage;
use Illuminate\Support\Facades\Route;

Route::page('/scripts', ScriptsIndexPage::class)->name('scripts.index');
Route::page('/scripts/{script}', ScriptShowPage::class)->name('scripts.show');
Route::post('/scripts/{script}', UpdateScriptController::class)->name('scripts.update');
Route::post('/scripts', CreateScriptController::class)->name('scripts.store');
Route::post('/scripts/{script}/revisions', CreateScriptRevisionController::class)->name('scripts.revisions.store');
Route::post('/scripts/{script}/test-runs', RepeatScriptTestRunController::class)->name('scripts.test-runs.store');
