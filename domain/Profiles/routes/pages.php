<?php

declare(strict_types=1);

use App\Http\Accounts\AccountOwnerCheck;
use Domain\Profiles\Http\Controllers\Pages\CancelScriptTestController;
use Domain\Profiles\Http\Controllers\Pages\CheckDraftPageController;
use Domain\Profiles\Http\Controllers\Pages\EditDraftPageController;
use Domain\Profiles\Http\Controllers\Pages\LoadScriptTemplateController;
use Domain\Profiles\Http\Controllers\Pages\RunScriptTestController;
use Domain\Profiles\Http\Controllers\Pages\SaveDraftPageController;
use Domain\Profiles\Http\Controllers\Pages\SaveScriptRevisionPageController;
use Domain\Profiles\Http\Controllers\ProfileScriptController;
use App\Http\Navigation\DeclaredPageCatalogue;
use Domain\Profiles\Http\Controllers\StartScriptEditorChatController;
use Domain\Profiles\Http\Controllers\RemoveScriptEditorChatController;
use Domain\Profiles\Http\Controllers\ReplaceScriptEditorChatController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', 'journal.user', 'journal.domain:Profiles'])->group(function (): void {
    Route::post('scripts/{profile}/draft/template', LoadScriptTemplateController::class)
        ->name('scripts.load-template')
        ->middleware('journal.check:'.AccountOwnerCheck::class);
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

Route::middleware(['web', 'auth', 'journal.user', 'journal.domain:Profiles', 'journal.domain:Chat', 'journal.check:'.AccountOwnerCheck::class])
    ->prefix('scripts/{profile}/chat')
    ->name('chat.script-editor.')
    ->group(function (): void {
        Route::post('start', StartScriptEditorChatController::class)->name('start');

        Route::post('{placement}/replace', ReplaceScriptEditorChatController::class)
            ->whereUlid('placement')->name('replace');

        Route::post('{placement}/remove', RemoveScriptEditorChatController::class)
            ->whereUlid('placement')->name('remove');
    });

