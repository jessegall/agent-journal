<?php

declare(strict_types=1);

use Domain\Scripts\Http\Controllers\ClearAgentStoreController;
use Domain\Scripts\Http\Controllers\ClearScriptStoreController;
use Domain\Scripts\Http\Controllers\ClearSharedStoreValueController;
use Domain\Scripts\Http\Controllers\ClearUserStoreController;
use Domain\Scripts\Http\Controllers\CreateScriptController;
use Domain\Scripts\Http\Controllers\FormatScriptController;
use Domain\Scripts\Http\Controllers\RepeatScriptTestRunController;
use Domain\Scripts\Http\Controllers\ScriptCompilationController;
use Domain\Scripts\Http\Controllers\UpdateScriptController;
use Domain\Scripts\Http\Pages\AgentStorePage;
use Domain\Scripts\Http\Pages\ScriptCompilationPage;
use Domain\Scripts\Http\Pages\ScriptFlowPage;
use Domain\Scripts\Http\Pages\ScriptNewPage;
use Domain\Scripts\Http\Pages\ScriptsIndexPage;
use Domain\Scripts\Http\Pages\ScriptStorePage;
use Domain\Scripts\Http\Pages\ScriptTestPage;
use Domain\Scripts\Http\Pages\ScriptVersionsPage;
use Domain\Scripts\Http\Pages\UserStorePage;
use Illuminate\Foundation\Http\Middleware\ConvertEmptyStringsToNull;
use Illuminate\Foundation\Http\Middleware\TrimStrings;
use Illuminate\Support\Facades\Route;

Route::page('/scripts', ScriptsIndexPage::class)->name('scripts.index');
Route::page('/scripts/new', ScriptNewPage::class)->name('scripts.new');
Route::post('/scripts', CreateScriptController::class)->name('scripts.create');
Route::post('/scripts/compile', ScriptCompilationController::class)->name('scripts.compile');
Route::page(ScriptCompilationPage::ROUTE, ScriptCompilationPage::class)->name('scripts.show');
Route::page(ScriptFlowPage::ROUTE, ScriptFlowPage::class)->name('scripts.flow');
Route::page(ScriptTestPage::ROUTE, ScriptTestPage::class)->name('scripts.test');
Route::page(ScriptStorePage::ROUTE, ScriptStorePage::class)->name('scripts.store');
Route::page(ScriptVersionsPage::ROUTE, ScriptVersionsPage::class)->name('scripts.versions');
Route::post('/scripts/{script}/format', FormatScriptController::class)->name('scripts.format');
Route::post('/scripts/{script}/store/clear', ClearScriptStoreController::class)->name('scripts.store.clear');
Route::post('/scripts/{script}/store/{storeValue}/clear', ClearSharedStoreValueController::class)->name('scripts.store.clear-shared');
Route::page(AgentStorePage::ROUTE, AgentStorePage::class)->name('agents.store');
Route::post('/agents/{agent}/store/clear', ClearAgentStoreController::class)->name('agents.store.clear');
Route::page(UserStorePage::ROUTE, UserStorePage::class)->name('settings.store');
Route::post('/settings/store/clear', ClearUserStoreController::class)->name('settings.store.clear');
// The text of a script is kept as it is typed, its last empty line included.
Route::post('/scripts/{script}', UpdateScriptController::class)
    ->withoutMiddleware([TrimStrings::class, ConvertEmptyStringsToNull::class])
    ->name('scripts.update');
Route::post('/scripts/{script}/test-runs', RepeatScriptTestRunController::class)->name('scripts.test-runs.store');
