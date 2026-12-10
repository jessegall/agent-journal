<?php

declare(strict_types=1);

use App\Deprecated\Accounts\Models\Account;
use App\Deprecated\Http\Navigation\DeclaredPageCatalogue;
use App\Deprecated\Support\Text\StableKey;
use Domain\Profiles\Http\Controllers\Pages\ApplyProfileSettingsController;
use Domain\Profiles\Http\Controllers\Pages\CancelScriptTestController;
use Domain\Profiles\Http\Controllers\Pages\EditDraftPageController;
use Domain\Profiles\Http\Controllers\Pages\LoadScriptTemplateController;
use Domain\Profiles\Http\Controllers\Pages\RunScriptTestController;
use Domain\Profiles\Http\Controllers\Pages\SaveDraftPageController;
use Domain\Profiles\Http\Controllers\Pages\SaveProfileSettingsController;
use Domain\Profiles\Http\Controllers\Pages\SaveScriptRevisionPageController;
use Domain\Profiles\Http\Controllers\Pages\ValidateDraftPageController;
use Domain\Profiles\Http\Controllers\ProfilesController;
use Domain\Profiles\Http\Controllers\ProfileScriptController;
use Domain\Profiles\Http\Controllers\RemoveScriptEditorController;
use Domain\Profiles\Http\Controllers\ReplaceScriptEditorChatController;
use Domain\Profiles\Http\Controllers\Skills\SetSkillAccessController;
use Domain\Profiles\Http\Controllers\StartScriptEditorChatController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', 'journal.user', 'journal.domain:Profiles'])->group(function (): void {
    Route::get('accounts/profiles', [ProfilesController::class, 'index'])
        ->name('accounts.profiles')
        ->middleware('can:read,'.Account::class)
        ->defaults(DeclaredPageCatalogue::PAGE_MARK, true);

    Route::get('accounts/profiles/{profile}', [ProfilesController::class, 'profile'])
        ->name('accounts.profile')
        ->middleware('can:read,'.Account::class)
        ->defaults(DeclaredPageCatalogue::PAGE_MARK, true);

    Route::post('accounts/profiles/{profile}/settings/save', SaveProfileSettingsController::class)
        ->name('accounts.profile-stage')
        ->middleware('can:read,'.Account::class);

    Route::post('accounts/profiles/{profile}/settings/apply', ApplyProfileSettingsController::class)
        ->name('accounts.profile-apply')
        ->middleware('can:read,'.Account::class);

    Route::post('skills/{skill}/profiles/{profile}', SetSkillAccessController::class)
        ->name('accounts.skill-access')
        ->where('skill', StableKey::ROUTE_PATTERN)
        ->middleware('can:read,'.Account::class);

    Route::post('scripts/{profile}/draft/template', LoadScriptTemplateController::class)
        ->name('scripts.load-template')
        ->middleware('can:read,'.Account::class);

    Route::get('scripts/{profile}', ProfileScriptController::class)
        ->name('scripts.profile-script')
        ->middleware('can:read,'.Account::class)
        ->defaults(DeclaredPageCatalogue::PAGE_MARK, true);

    Route::post('scripts/{profile}/draft/validate', ValidateDraftPageController::class)
        ->name('scripts.validate-draft')
        ->middleware('can:read,'.Account::class);

    Route::post('scripts/{profile}/draft/edit', EditDraftPageController::class)
        ->name('scripts.edit-draft')
        ->middleware('can:read,'.Account::class);

    Route::post('scripts/{profile}/draft/publish', SaveScriptRevisionPageController::class)
        ->name('scripts.save-revision')
        ->middleware('can:read,'.Account::class);

    Route::post('scripts/{profile}/draft/test', RunScriptTestController::class)
        ->name('scripts.test-draft')
        ->middleware('can:read,'.Account::class);

    Route::post('scripts/{profile}/runs/{run}/cancel', CancelScriptTestController::class)
        ->whereUlid('run')->name('scripts.cancel-test')
        ->middleware('can:read,'.Account::class);

    Route::post('scripts/{profile}/draft/save', SaveDraftPageController::class)
        ->name('scripts.save-draft')
        ->middleware('can:read,'.Account::class);
});

Route::middleware([
    'web',
    'auth',
    'journal.user',
    'journal.domain:Profiles',
    'journal.domain:Chat',
    'can:read,'.Account::class,
])
    ->prefix('scripts/{profile}/chat')
    ->name('chat.script-editor.')
    ->group(function (): void {
        Route::post('start', StartScriptEditorChatController::class)->name('start');

        Route::post('{placement}/replace', ReplaceScriptEditorChatController::class)
            ->whereUlid('placement')->name('replace');

        Route::post('{placement}/remove', RemoveScriptEditorController::class)
            ->whereUlid('placement')->name('remove');
    });
