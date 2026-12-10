<?php

declare(strict_types=1);

use App\Deprecated\Accounts\Models\Account;
use App\Deprecated\Http\Controllers\AccountsController;
use App\Deprecated\Http\Controllers\CancelSignInController;
use App\Deprecated\Http\Controllers\RemoveAccountController;
use App\Deprecated\Http\Controllers\RenameAccountController;
use App\Deprecated\Http\Controllers\SetStartDefaultsController;
use App\Deprecated\Http\Controllers\SignInAgainController;
use App\Deprecated\Http\Controllers\SignInChallengeController;
use App\Deprecated\Http\Controllers\Skills\SkillsController;
use App\Deprecated\Http\Controllers\Skills\TurnSkillOffController;
use App\Deprecated\Http\Controllers\Skills\TurnSkillOnController;
use App\Deprecated\Http\Controllers\StartSignInController;
use App\Deprecated\Http\Controllers\SubmitSignInCodeController;
use App\Deprecated\Http\Navigation\DeclaredPageCatalogue;
use App\Deprecated\Support\Text\StableKey;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', 'journal.user'])->group(function (): void {
    Route::get('accounts', [AccountsController::class, 'index'])
        ->name('accounts.accounts')
        ->middleware('can:read,'.Account::class)
        ->defaults(DeclaredPageCatalogue::PAGE_MARK, true);
    // Adding an account and signing one in again have their own addresses, declared before accounts/{account}.
    Route::get('accounts/new', [AccountsController::class, 'new'])
        ->name('accounts.new')
        ->middleware('can:read,'.Account::class)
        ->defaults(DeclaredPageCatalogue::PAGE_MARK, true);
    Route::get('accounts/{account}/sign-in-again', [AccountsController::class, 'renewal'])
        ->name('accounts.renewal')
        ->middleware('can:read,'.Account::class)
        ->defaults(DeclaredPageCatalogue::PAGE_MARK, true);
    Route::get('skills', [SkillsController::class, 'index'])
        ->name('accounts.skills')
        ->middleware('can:read,'.Account::class)
        ->defaults(DeclaredPageCatalogue::PAGE_MARK, true);
    Route::get('skills/{skill}', [SkillsController::class, 'skill'])
        ->name('accounts.skill')
        ->where('skill', StableKey::ROUTE_PATTERN)
        ->middleware('can:read,'.Account::class)
        ->defaults(DeclaredPageCatalogue::PAGE_MARK, true);
    Route::post('skills/{skill}/on', TurnSkillOnController::class)
        ->name('accounts.skill-on')
        ->where('skill', StableKey::ROUTE_PATTERN)
        ->middleware('can:read,'.Account::class);
    Route::post('skills/{skill}/off', TurnSkillOffController::class)
        ->name('accounts.skill-off')
        ->where('skill', StableKey::ROUTE_PATTERN)
        ->middleware('can:read,'.Account::class);
    Route::get('accounts/{account}', [AccountsController::class, 'account'])
        ->name('accounts.account')
        ->whereUlid('account')
        ->middleware('can:read,'.Account::class)
        ->defaults(DeclaredPageCatalogue::PAGE_MARK, true);
    Route::post('accounts/{account}/start-defaults', SetStartDefaultsController::class)
        ->name('accounts.start-defaults')
        ->middleware('can:read,'.Account::class);
    Route::patch('accounts/{account}', RenameAccountController::class)
        ->name('accounts.rename')
        ->middleware('can:read,'.Account::class);
    Route::post('accounts/sign-ins', StartSignInController::class)
        ->name('accounts.start-sign-in')
        ->middleware('can:read,'.Account::class);
    Route::post('accounts/{account}/sign-in-again', SignInAgainController::class)
        ->name('accounts.sign-in-again')
        ->middleware('can:read,'.Account::class);
    Route::delete('accounts/{account}', RemoveAccountController::class)
        ->name('accounts.remove')
        ->middleware('can:read,'.Account::class);
    Route::post('accounts/sign-ins/{attempt}/challenge', SignInChallengeController::class)
        ->name('accounts.challenge')
        ->middleware('can:read,'.Account::class);
    Route::post('accounts/sign-ins/{attempt}/code', SubmitSignInCodeController::class)
        ->name('accounts.submit-code')
        ->middleware('can:read,'.Account::class);
    Route::post('accounts/sign-ins/{attempt}/cancel', CancelSignInController::class)
        ->name('accounts.cancel-sign-in')
        ->middleware('can:read,'.Account::class);
});
