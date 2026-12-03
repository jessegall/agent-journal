<?php

declare(strict_types=1);

use App\Accounts\AccountOwnerCheck;
use App\Http\Controllers\Pages\CheckDraftPageController;
use App\Http\Controllers\Pages\SaveDraftPageController;
use App\Http\Controllers\ProfileScriptController;
use App\Http\Navigation\DeclaredPages;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', 'journal.user'])->group(function (): void {
    Route::get('scripts/{profile}', ProfileScriptController::class)
        ->name('scripts.profile-script')
        ->middleware('journal.check:'.AccountOwnerCheck::class)
        ->defaults(DeclaredPages::PAGE_MARK, true);
    Route::post('scripts/{profile}/draft/check', CheckDraftPageController::class)
        ->name('scripts.check-draft')
        ->middleware('journal.check:'.AccountOwnerCheck::class);
    Route::post('scripts/{profile}/draft/save', SaveDraftPageController::class)
        ->name('scripts.save-draft')
        ->middleware('journal.check:'.AccountOwnerCheck::class);
});
