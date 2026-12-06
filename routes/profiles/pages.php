<?php

declare(strict_types=1);

use App\Http\Accounts\AccountOwnerCheck;
use App\Http\Controllers\AccountsController;
use App\Http\Controllers\CancelSignInController;
use App\Http\Controllers\Pages\ApplyProfileSettingsController;
use App\Http\Controllers\Pages\SaveProfileSettingsController;
use App\Http\Controllers\ProfilesController;
use App\Http\Controllers\RemoveAccountController;
use App\Http\Controllers\RenameAccountController;
use App\Http\Controllers\SetStartDefaultsController;
use App\Http\Controllers\SignInAgainController;
use App\Http\Controllers\SignInChallengeController;
use App\Http\Controllers\Skills\SetSkillAccessController;
use App\Http\Controllers\Skills\SkillsController;
use App\Http\Controllers\Skills\TurnSkillOffController;
use App\Http\Controllers\Skills\TurnSkillOnController;
use App\Http\Controllers\StartSignInController;
use App\Http\Controllers\SubmitSignInCodeController;
use App\Http\Navigation\DeclaredPageCatalogue;
use App\Support\Text\StableKey;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', 'journal.user'])->group(function (): void {
    Route::get('accounts', [AccountsController::class, 'index'])
        ->name('accounts.accounts')
        ->middleware('journal.check:'.AccountOwnerCheck::class)
        ->defaults(DeclaredPageCatalogue::PAGE_MARK, true);
    // Adding an account and signing one in again have their own addresses, declared before accounts/{account}.
    Route::get('accounts/new', [AccountsController::class, 'new'])
        ->name('accounts.new')
        ->middleware('journal.check:'.AccountOwnerCheck::class)
        ->defaults(DeclaredPageCatalogue::PAGE_MARK, true);
    Route::get('accounts/{account}/sign-in-again', [AccountsController::class, 'renewal'])
        ->name('accounts.renewal')
        ->middleware('journal.check:'.AccountOwnerCheck::class)
        ->defaults(DeclaredPageCatalogue::PAGE_MARK, true);
    Route::get('accounts/profiles', [ProfilesController::class, 'index'])
        ->name('accounts.profiles')
        ->middleware('journal.check:'.AccountOwnerCheck::class)
        ->defaults(DeclaredPageCatalogue::PAGE_MARK, true);
    Route::get('accounts/profiles/{profile}', [ProfilesController::class, 'profile'])
        ->name('accounts.profile')
        ->middleware('journal.check:'.AccountOwnerCheck::class)
        ->defaults(DeclaredPageCatalogue::PAGE_MARK, true);
    Route::post('accounts/profiles/{profile}/settings/save', SaveProfileSettingsController::class)
        ->name('accounts.profile-stage')
        ->middleware('journal.check:'.AccountOwnerCheck::class);
    Route::post('accounts/profiles/{profile}/settings/apply', ApplyProfileSettingsController::class)
        ->name('accounts.profile-apply')
        ->middleware('journal.check:'.AccountOwnerCheck::class);
    Route::get('skills', [SkillsController::class, 'index'])
        ->name('accounts.skills')
        ->middleware('journal.check:'.AccountOwnerCheck::class)
        ->defaults(DeclaredPageCatalogue::PAGE_MARK, true);
    Route::get('skills/{skill}', [SkillsController::class, 'skill'])
        ->name('accounts.skill')
        ->where('skill', StableKey::ROUTE_PATTERN)
        ->middleware('journal.check:'.AccountOwnerCheck::class)
        ->defaults(DeclaredPageCatalogue::PAGE_MARK, true);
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
    Route::get('accounts/{account}', [AccountsController::class, 'account'])
        ->name('accounts.account')
        ->whereUlid('account')
        ->middleware('journal.check:'.AccountOwnerCheck::class)
        ->defaults(DeclaredPageCatalogue::PAGE_MARK, true);
    Route::post('accounts/{account}/start-defaults', SetStartDefaultsController::class)
        ->name('accounts.start-defaults')
        ->middleware('journal.check:'.AccountOwnerCheck::class);
    Route::patch('accounts/{account}', RenameAccountController::class)
        ->name('accounts.rename')
        ->middleware('journal.check:'.AccountOwnerCheck::class);
    Route::post('accounts/sign-ins', StartSignInController::class)
        ->name('accounts.start-sign-in')
        ->middleware('journal.check:'.AccountOwnerCheck::class);
    Route::post('accounts/{account}/sign-in-again', SignInAgainController::class)
        ->name('accounts.sign-in-again')
        ->middleware('journal.check:'.AccountOwnerCheck::class);
    Route::delete('accounts/{account}', RemoveAccountController::class)
        ->name('accounts.remove')
        ->middleware('journal.check:'.AccountOwnerCheck::class);
    Route::post('accounts/sign-ins/{attempt}/challenge', SignInChallengeController::class)
        ->name('accounts.challenge')
        ->middleware('journal.check:'.AccountOwnerCheck::class);
    Route::post('accounts/sign-ins/{attempt}/code', SubmitSignInCodeController::class)
        ->name('accounts.submit-code')
        ->middleware('journal.check:'.AccountOwnerCheck::class);
    Route::post('accounts/sign-ins/{attempt}/cancel', CancelSignInController::class)
        ->name('accounts.cancel-sign-in')
        ->middleware('journal.check:'.AccountOwnerCheck::class);
});
