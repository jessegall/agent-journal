<?php

declare(strict_types=1);

use App\Accounts\AccountOwnerCheck;
use App\Http\Controllers\AccountsController;
use App\Http\Controllers\AccountStartController;
use App\Http\Controllers\CancelSignInController;
use App\Http\Controllers\DismissAccountNoticeController;
use App\Http\Controllers\ProfilesController;
use App\Http\Controllers\RecheckAccountController;
use App\Http\Controllers\RemoveAccountController;
use App\Http\Controllers\RenameAccountController;
use App\Http\Controllers\RetryAccountCleanupController;
use App\Http\Controllers\RetryAttemptCleanupController;
use App\Http\Controllers\SetStartDefaultsController;
use App\Http\Controllers\SignInAgainController;
use App\Http\Controllers\SignInChallengeController;
use App\Http\Controllers\Skills\SetSkillAccessController;
use App\Http\Controllers\Skills\SkillsController;
use App\Http\Controllers\Skills\TurnSkillOffController;
use App\Http\Controllers\Skills\TurnSkillOnController;
use App\Http\Controllers\StartSignInController;
use App\Http\Controllers\SubmitSignInCodeController;
use App\Navigation\DeclaredPages;
use App\Text\StableKey;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', 'journal.user'])->group(function (): void {
    Route::get('accounts', AccountsController::class)
        ->name('accounts.accounts')
        ->middleware('journal.check:'.AccountOwnerCheck::class)
        ->defaults(DeclaredPages::PAGE_MARK, true);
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
    Route::get('accounts/starts/{session}', AccountStartController::class)
        ->name('accounts.account-start')
        ->middleware('journal.check:'.AccountOwnerCheck::class)
        ->defaults(DeclaredPages::PAGE_MARK, true);
    Route::get('accounts/{account}', AccountsController::class)
        ->name('accounts.account')
        ->whereUlid('account')
        ->middleware('journal.check:'.AccountOwnerCheck::class)
        ->defaults(DeclaredPages::PAGE_MARK, true);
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
    Route::post('accounts/{account}/cleanup/retry', RetryAccountCleanupController::class)
        ->name('accounts.retry-cleanup')
        ->middleware('journal.check:'.AccountOwnerCheck::class);
    Route::post('accounts/{account}/recheck', RecheckAccountController::class)
        ->name('accounts.recheck')
        ->middleware('journal.check:'.AccountOwnerCheck::class);
    Route::post('accounts/sign-ins/{attempt}/cleanup/retry', RetryAttemptCleanupController::class)
        ->name('accounts.retry-sign-in-cleanup')
        ->middleware('journal.check:'.AccountOwnerCheck::class);
    Route::post('accounts/notices/{notice}/dismiss', DismissAccountNoticeController::class)
        ->name('accounts.dismiss')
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
