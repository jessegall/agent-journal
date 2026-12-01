<?php

declare(strict_types=1);

use App\Accounts\AccountOwnerCheck;
use App\Http\Controllers\AccountsController;
use App\Http\Controllers\AddAccountController;
use App\Http\Controllers\ProfilesController;
use App\Http\Controllers\RemoveAccountController;
use App\Http\Controllers\RenameAccountController;
use App\Http\Controllers\Skills\SetSkillAccessController;
use App\Http\Controllers\Skills\SkillsController;
use App\Http\Controllers\Skills\TurnSkillOffController;
use App\Http\Controllers\Skills\TurnSkillOnController;
use App\Navigation\DeclaredPages;
use App\Text\StableKey;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', 'journal.user'])->group(function (): void {
    Route::get('accounts', AccountsController::class)
        ->name('accounts.accounts')
        ->middleware('journal.check:'.AccountOwnerCheck::class)
        ->defaults(DeclaredPages::PAGE_MARK, true);
    Route::post('accounts', AddAccountController::class)
        ->name('accounts.add')
        ->middleware('journal.check:'.AccountOwnerCheck::class);
    Route::get('accounts/profiles', ProfilesController::class)
        ->name('accounts.profiles')
        ->middleware('journal.check:'.AccountOwnerCheck::class)
        ->defaults(DeclaredPages::PAGE_MARK, true);
    Route::get('accounts/profiles/{profile}', ProfilesController::class)
        ->name('accounts.profile')
        ->middleware('journal.check:'.AccountOwnerCheck::class)
        ->defaults(DeclaredPages::PAGE_MARK, true);
    Route::get('skills', SkillsController::class)
        ->name('accounts.skills')
        ->middleware('journal.check:'.AccountOwnerCheck::class)
        ->defaults(DeclaredPages::PAGE_MARK, true);
    Route::get('skills/{skill}', SkillsController::class)
        ->name('accounts.skill')
        ->where('skill', StableKey::ROUTE_PATTERN)
        ->middleware('journal.check:'.AccountOwnerCheck::class)
        ->defaults(DeclaredPages::PAGE_MARK, true);
    Route::post('skills/{skill}/on', TurnSkillOnController::class)
        ->name('accounts.skill-on')
        ->where('skill', StableKey::ROUTE_PATTERN)
        ->middleware('journal.check:'.AccountOwnerCheck::class);
    Route::post('skills/{skill}/off', TurnSkillOffController::class)
        ->name('accounts.skill-off')
        ->where('skill', StableKey::ROUTE_PATTERN)
        ->middleware('journal.check:'.AccountOwnerCheck::class);
    Route::post('skills/{skill}/profiles/{profile}', SetSkillAccessController::class)
        ->name('accounts.skill-access')
        ->where('skill', StableKey::ROUTE_PATTERN)
        ->middleware('journal.check:'.AccountOwnerCheck::class);
    Route::get('accounts/{account}', AccountsController::class)
        ->name('accounts.account')
        ->whereUlid('account')
        ->middleware('journal.check:'.AccountOwnerCheck::class)
        ->defaults(DeclaredPages::PAGE_MARK, true);
    Route::patch('accounts/{account}', RenameAccountController::class)
        ->name('accounts.rename')
        ->middleware('journal.check:'.AccountOwnerCheck::class);
    Route::delete('accounts/{account}', RemoveAccountController::class)
        ->name('accounts.remove')
        ->middleware('journal.check:'.AccountOwnerCheck::class);
});
