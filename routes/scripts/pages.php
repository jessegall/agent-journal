<?php

declare(strict_types=1);

use App\Http\Accounts\AccountOwnerCheck;
use App\Http\Controllers\Pages\CancelScriptTestController;
use App\Http\Controllers\Pages\CheckDraftPageController;
use App\Http\Controllers\Pages\EditDraftPageController;
use App\Http\Controllers\Pages\LoadScriptTemplateController;
use App\Http\Controllers\Pages\RemoveScriptTemplateController;
use App\Http\Controllers\Pages\RenameScriptTemplateController;
use App\Http\Controllers\Pages\RunScriptTestController;
use App\Http\Controllers\Pages\SaveDraftPageController;
use App\Http\Controllers\Pages\SaveScriptRevisionPageController;
use App\Http\Controllers\Pages\SaveScriptTemplateController;
use App\Http\Controllers\Pages\ScriptTemplatesController;
use App\Http\Controllers\ProfileScriptController;
use App\Http\Navigation\DeclaredPageCatalogue;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', 'journal.user'])->group(function (): void {
    Route::middleware('journal.check:'.AccountOwnerCheck::class)->group(function (): void {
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
        Route::post('scripts/{profile}/draft/template', LoadScriptTemplateController::class)
            ->name('scripts.load-template');
    });

    Route::get('scripts/{profile}', ProfileScriptController::class)
        ->name('scripts.profile-script')
        ->middleware('journal.check:'.AccountOwnerCheck::class)
        ->defaults(DeclaredPageCatalogue::PAGE_MARK, true);
    Route::post('scripts/{profile}/draft/check', CheckDraftPageController::class)
        ->name('scripts.check-draft')
        ->middleware('journal.check:'.AccountOwnerCheck::class);
    Route::post('scripts/{profile}/draft/edit', EditDraftPageController::class)
        ->name('scripts.edit-draft')
        ->middleware('journal.check:'.AccountOwnerCheck::class);
    Route::post('scripts/{profile}/draft/publish', SaveScriptRevisionPageController::class)
        ->name('scripts.save-revision')
        ->middleware('journal.check:'.AccountOwnerCheck::class);
    Route::post('scripts/{profile}/draft/test', RunScriptTestController::class)
        ->name('scripts.test-draft')
        ->middleware('journal.check:'.AccountOwnerCheck::class);
    Route::post('scripts/{profile}/runs/{run}/cancel', CancelScriptTestController::class)
        ->whereUlid('run')->name('scripts.cancel-test')
        ->middleware('journal.check:'.AccountOwnerCheck::class);
    Route::post('scripts/{profile}/draft/save', SaveDraftPageController::class)
        ->name('scripts.save-draft')
        ->middleware('journal.check:'.AccountOwnerCheck::class);
});
