<?php

declare(strict_types=1);

use App\Http\Controllers\AccountSetup\CreateFirstAccountController;
use App\Http\Controllers\AccountSetup\SaveAccountEmailController;
use App\Http\Controllers\AccountSetup\SaveAccountNameController;
use App\Http\Controllers\AccountSetup\ShowAccountBackupCodesController;
use App\Http\Controllers\AccountSetup\ShowAccountDoneController;
use App\Http\Controllers\AccountSetup\ShowAccountEmailController;
use App\Http\Controllers\AccountSetup\ShowAccountNameController;
use App\Http\Controllers\AccountSetup\ShowAccountPasswordController;
use App\Http\Controllers\AccountSetup\ShowAccountScanController;
use App\Http\Controllers\AccountSetup\ShowAccountTwoStepController;
use App\Http\Controllers\AccountSetup\ShowAccountWelcomeController;
use App\Http\Controllers\Web\AppCodeChallengeController;
use App\Http\Controllers\Web\BackupCodeChallengeController;
use App\Http\Controllers\Web\LoginController;
use App\Http\Controllers\Web\OpeningJournalController;
use App\Http\Middleware\Web\SendToSetupWithoutAccount;
use App\Http\Middleware\Web\SendToSignInWithAccount;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'guest'])->group(function (): void {
    Route::get('/login', LoginController::class)->middleware(SendToSetupWithoutAccount::class)->name('login');
    Route::get('/two-factor-challenge', AppCodeChallengeController::class)->name('two-factor.login');
    Route::get('/two-factor-challenge/backup-code', BackupCodeChallengeController::class)->name('two-factor.backup');
});

// Setup's account steps make the journal's first account; they are open only while it has none, like an installer.
Route::middleware(['web', 'guest', SendToSignInWithAccount::class])->prefix('account-setup')->group(function (): void {
    Route::get('/', ShowAccountWelcomeController::class)->name('account-setup.welcome');
    Route::get('name', ShowAccountNameController::class)->name('account-setup.name');
    Route::post('name', SaveAccountNameController::class)->name('account-setup.name.save');
    Route::get('email', ShowAccountEmailController::class)->name('account-setup.email');
    Route::post('email', SaveAccountEmailController::class)->name('account-setup.email.save');
    Route::get('password', ShowAccountPasswordController::class)->name('account-setup.password');
    Route::post('password', CreateFirstAccountController::class)->name('account-setup.create');
});

// The steps after Create account, for the account it signed in: two-step sign-in, offered, and the way on.
Route::middleware(['web', 'auth', 'journal.user'])->prefix('account-setup')->group(function (): void {
    Route::get('two-step', ShowAccountTwoStepController::class)->name('account-setup.two-step');
    Route::get('two-step/scan', ShowAccountScanController::class)->name('account-setup.scan');
    Route::get('two-step/backup-codes', ShowAccountBackupCodesController::class)->name('account-setup.backup-codes');
    Route::get('done', ShowAccountDoneController::class)->name('account-setup.done');
});

Route::middleware(['web', 'auth', 'journal.user'])->group(function (): void {
    Route::get('/opening', OpeningJournalController::class)->name('login.opening');
});
