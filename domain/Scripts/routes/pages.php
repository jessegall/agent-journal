<?php

declare(strict_types=1);

use App\Deprecated\Accounts\Models\Account;
use App\Deprecated\Http\Navigation\DeclaredPageCatalogue;
use Domain\Scripts\Http\Controllers\Pages\RemoveScriptTemplateController;
use Domain\Scripts\Http\Controllers\Pages\RenameScriptTemplateController;
use Domain\Scripts\Http\Controllers\Pages\SaveScriptTemplateController;
use Domain\Scripts\Http\Controllers\Pages\ScriptTemplatesController;
use Domain\Scripts\Http\Controllers\ShowScriptRunController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', 'journal.user', 'journal.domain:Scripts', 'can:read,'.Account::class])
    ->group(function (): void {
        Route::get('scripts', [ScriptTemplatesController::class, 'index'])
            ->name('scripts.templates')
            ->defaults(DeclaredPageCatalogue::PAGE_MARK, true);

        // The examples view and each open template have their own address, declared before scripts/{profile}.
        Route::get('scripts/examples', [ScriptTemplatesController::class, 'index'])
            ->name('scripts.examples')
            ->defaults(DeclaredPageCatalogue::PAGE_MARK, true);

        Route::get('scripts/examples/{example}', [ScriptTemplatesController::class, 'example'])
            ->name('scripts.example')
            ->defaults(DeclaredPageCatalogue::PAGE_MARK, true);

        Route::get('scripts/templates/{template}', [ScriptTemplatesController::class, 'template'])
            ->whereUlid('template')
            ->name('scripts.template')
            ->defaults(DeclaredPageCatalogue::PAGE_MARK, true);

        Route::post('scripts/templates', SaveScriptTemplateController::class)
            ->name('scripts.save-template');

        Route::post('scripts/templates/{template}/rename', RenameScriptTemplateController::class)
            ->whereUlid('template')
            ->name('scripts.rename-template');

        Route::delete('scripts/templates/{template}', RemoveScriptTemplateController::class)
            ->whereUlid('template')
            ->name('scripts.remove-template');
    });

Route::middleware(['web', 'auth', 'journal.user'])->prefix('scripts')->name('scripts.')->group(function (): void {
    Route::post('/runs/show', ShowScriptRunController::class)->name('runs.show');
});
