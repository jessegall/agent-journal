<?php

declare(strict_types=1);

use App\Http\Controllers\Accounts\StartAccountLoginController;
use App\Http\Controllers\Accounts\SubmitAccountLoginCodeController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\Hooks\FileChangesController;
use App\Http\Controllers\Hooks\HookController;
use App\Http\Controllers\Hooks\ShellLineController;
use App\Http\Controllers\Hooks\ShellSegmentController;
use App\Http\Controllers\Publishing\PublishAgentFilesController;
use App\Http\Controllers\RunReaderActionController;
use App\Http\Controllers\Settings\ResetSettingController;
use App\Http\Controllers\Settings\UpdateSettingController;
use App\Http\Controllers\Setup\ConfirmTwoStepController;
use App\Http\Controllers\Setup\CreateAccountController;
use App\Http\Controllers\Setup\CreateFirstUserController;
use App\Http\Controllers\Setup\EnableTwoStepController;
use App\Http\Controllers\Setup\RecordSetupProgressController;
use App\Http\Controllers\Setup\SaveSetupEmailController;
use App\Http\Controllers\Setup\SaveSetupNameController;
use App\Http\Controllers\SignIn\ConfirmSignInCodeController;
use App\Http\Controllers\SignIn\SignInController;
use App\Http\Controllers\SignIn\SignOutController;
use App\Http\Middleware\ActAsDriverRun;
use App\Http\Middleware\RedirectWhenSetUp;
use App\Http\Middleware\SendToSetupWithoutUser;
use App\Http\Pages\Login\AppCodeChallengePage;
use App\Http\Pages\Login\BackupCodeChallengePage;
use App\Http\Pages\Login\LoginPage;
use App\Http\Pages\Settings\SettingsPage;
use App\Http\Pages\Settings\SetupsIndexPage;
use App\Http\Pages\Setups\FirstAccount\BackupCodesSetupPage;
use App\Http\Pages\Setups\FirstAccount\DoneSetupPage;
use App\Http\Pages\Setups\FirstAccount\EmailSetupPage;
use App\Http\Pages\Setups\FirstAccount\ExtraSecuritySetupPage;
use App\Http\Pages\Setups\FirstAccount\NameSetupPage;
use App\Http\Pages\Setups\FirstAccount\PasswordSetupPage;
use App\Http\Pages\Setups\FirstAccount\ScanSetupPage;
use App\Http\Pages\Setups\FirstAccount\WelcomeSetupPage;
use App\Http\Responses\NotFoundResponder;
use Illuminate\Foundation\Http\Middleware\ConvertEmptyStringsToNull;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Http\Middleware\TrimStrings;
use Illuminate\Support\Facades\Route;

Route::page('/login', LoginPage::class)->middleware(['guest', SendToSetupWithoutUser::class])->name('login');
Route::post('/login', SignInController::class)->middleware('guest')->name('login.store');
Route::page('/login/code', AppCodeChallengePage::class)->middleware('guest')->name('login.code');
Route::page('/login/backup-code', BackupCodeChallengePage::class)->middleware('guest')->name('login.backup-code');

Route::post('/login/code', ConfirmSignInCodeController::class)->middleware([
    'guest',
    'throttle:5,1',
])->name('login.code.store');

Route::post('/logout', SignOutController::class)->middleware('auth')->name('logout');
Route::page('/settings', SettingsPage::class)->middleware('auth')->name('settings');
Route::page('/settings/setups', SetupsIndexPage::class)->middleware('auth')->name('settings.setups');
Route::post('/actions/{command}/{target?}', RunReaderActionController::class)->middleware('auth')->name('actions.run');
Route::post('/settings/{setting}', UpdateSettingController::class)->middleware('auth')->name('settings.update');
Route::post('/settings/{setting}/reset', ResetSettingController::class)->middleware('auth')->name('settings.reset');
Route::post('/publications', PublishAgentFilesController::class)->middleware('auth')->name('publications.store');
Route::page('/setup', WelcomeSetupPage::class)->middleware(['guest', RedirectWhenSetUp::class])->name('setup');
Route::page('/setup/name', NameSetupPage::class)->middleware(['guest', RedirectWhenSetUp::class])->name('setup.name');

Route::post('/setup/name', SaveSetupNameController::class)->middleware([
    'guest',
    RedirectWhenSetUp::class,
])->name('setup.name.store');

Route::page('/setup/email', EmailSetupPage::class)->middleware([
    'guest',
    RedirectWhenSetUp::class,
])->name('setup.email');

Route::post('/setup/email', SaveSetupEmailController::class)->middleware([
    'guest',
    RedirectWhenSetUp::class,
])->name('setup.email.store');

Route::page('/setup/password', PasswordSetupPage::class)->middleware([
    'guest',
    RedirectWhenSetUp::class,
])->name('setup.password');

Route::post('/setup', CreateFirstUserController::class)->middleware([
    'guest',
    RedirectWhenSetUp::class,
])->name('setup.store');

Route::page('/setup/security', ExtraSecuritySetupPage::class)->middleware('auth')->name('setup.security');
Route::post('/setup/security', EnableTwoStepController::class)->middleware('auth')->name('setup.security.store');
Route::page('/setup/scan', ScanSetupPage::class)->middleware('auth')->name('setup.scan');
Route::post('/setup/scan', ConfirmTwoStepController::class)->middleware('auth')->name('setup.scan.store');
Route::page('/setup/codes', BackupCodesSetupPage::class)->middleware('auth')->name('setup.codes');
Route::page('/setup/done', DoneSetupPage::class)->middleware('auth')->name('setup.done');
Route::post('/setups/{setup}', RecordSetupProgressController::class)->middleware('auth')->name('setups.update');
Route::post('/setup/accounts', CreateAccountController::class)->middleware('auth')->name('setup.accounts.store');
Route::post('/accounts/logins', StartAccountLoginController::class)->middleware('auth')->name('accounts.logins.store');
Route::post('/accounts/logins/{login}/code', SubmitAccountLoginCodeController::class)->middleware('auth')->name('accounts.logins.code');

// A program calls these, with no form and no session; its text is read exactly as it was sent.
Route::withoutMiddleware([PreventRequestForgery::class, TrimStrings::class, ConvertEmptyStringsToNull::class])
    ->group(function (): void {
        Route::post('/hooks/{provider}', HookController::class)->middleware(ActAsDriverRun::class)->name('hooks');
        Route::post('/shell-lines', ShellLineController::class)->middleware(ActAsDriverRun::class)->name('shell-lines');
        Route::post('/shell-segments/{segment}', ShellSegmentController::class)->name('shell-segments');
        Route::post('/file-changes', FileChangesController::class)->middleware(ActAsDriverRun::class)->name('file-changes');
    });

Route::get('/', HomeController::class)->middleware('auth')->name('home');
Route::fallback(NotFoundResponder::class)->middleware('auth');
