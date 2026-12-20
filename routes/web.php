<?php

declare(strict_types=1);

use App\Http\Controllers\Accounts\CancelAccountLoginController;
use App\Http\Controllers\Accounts\StartAccountLoginController;
use App\Http\Controllers\Accounts\SubmitAccountLoginCodeController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\Hooks\FileChangesController;
use App\Http\Controllers\Hooks\HookController;
use App\Http\Controllers\Hooks\ShellLineController;
use App\Http\Controllers\Hooks\ShellSegmentController;
use App\Http\Controllers\Hooks\ShellSegmentOutputController;
use App\Http\Controllers\Publishing\PublishAgentFilesController;
use App\Http\Controllers\Records\DownloadRecordController;
use App\Http\Controllers\RunReaderActionController;
use App\Http\Controllers\Settings\RequestUninstallController;
use App\Http\Controllers\Settings\RequestUpdateController;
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
use App\Http\Middleware\SensitiveRoute;
use App\Http\Middleware\SignInThrottle;
use App\Http\Responses\NotFoundResponder;
use Illuminate\Foundation\Http\Middleware\ConvertEmptyStringsToNull;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Http\Middleware\TrimStrings;
use Illuminate\Support\Facades\Route;

Route::post('/login', SignInController::class)
    ->middleware(['guest', SignInThrottle::class.':email,tries'])
    ->defaults(SensitiveRoute::DEFAULT, true)
    ->name('login.store');

Route::post('/login/code', ConfirmSignInCodeController::class)->middleware([
    'guest',
    SignInThrottle::class.':code,code',
])->defaults(SensitiveRoute::DEFAULT, true)->name('login.code.store');

Route::post('/logout', SignOutController::class)->middleware('auth')->name('logout');
Route::post('/actions/{command}/{target?}', RunReaderActionController::class)->middleware('auth')->name('actions.run');
Route::post('/settings/updates/request', RequestUpdateController::class)->middleware('auth')->name('settings.updates.request');
Route::post('/settings/uninstall', RequestUninstallController::class)->middleware('auth')->name('settings.uninstall');
Route::post('/settings/{setting}', UpdateSettingController::class)->middleware('auth')->name('settings.update');
Route::post('/settings/{setting}/reset', ResetSettingController::class)->middleware('auth')->name('settings.reset');
Route::post('/publications', PublishAgentFilesController::class)->middleware('auth')->name('publications.store');

Route::post('/setup/name', SaveSetupNameController::class)->middleware([
    'guest',
    RedirectWhenSetUp::class,
])->name('setup.name.store');

Route::post('/setup/email', SaveSetupEmailController::class)->middleware([
    'guest',
    RedirectWhenSetUp::class,
])->name('setup.email.store');

Route::post('/setup', CreateFirstUserController::class)->middleware([
    'guest',
    RedirectWhenSetUp::class,
])->name('setup.store');
Route::post('/setup/security', EnableTwoStepController::class)->middleware('auth')->name('setup.security.store');
Route::post('/setup/scan', ConfirmTwoStepController::class)->middleware('auth')->name('setup.scan.store');
Route::post('/setups/{setup}', RecordSetupProgressController::class)->middleware('auth')->name('setups.update');
Route::post('/setup/accounts', CreateAccountController::class)->middleware('auth')->name('setup.accounts.store');
Route::post('/accounts/logins', StartAccountLoginController::class)->middleware('auth')->name('accounts.logins.store');
Route::post('/accounts/logins/{login}/code', SubmitAccountLoginCodeController::class)
    ->middleware('auth')
    ->defaults(SensitiveRoute::DEFAULT, true)
    ->name('accounts.logins.code');
Route::post('/accounts/logins/{login}/cancel', CancelAccountLoginController::class)->middleware('auth')->name('accounts.logins.cancel');

// A driver calls these, with no form and no session; its text is read exactly as it was sent.
Route::withoutMiddleware([PreventRequestForgery::class, TrimStrings::class, ConvertEmptyStringsToNull::class])
    ->group(function (): void {
        Route::post('/hooks/{provider}', HookController::class)->middleware(ActAsDriverRun::class)->name('hooks');
        Route::post('/shell-lines', ShellLineController::class)->middleware(ActAsDriverRun::class)->name('shell-lines');
        Route::post('/shell-segments/{segment}', ShellSegmentController::class)->name('shell-segments');
        Route::post('/shell-segments/{segment}/output', ShellSegmentOutputController::class)->name('shell-segments.output');
        Route::post('/file-changes', FileChangesController::class)->middleware(ActAsDriverRun::class)->name('file-changes');
    });

Route::get('/records/{type}/{id}/download', DownloadRecordController::class)->middleware('auth')->name('records.download');
Route::get('/', HomeController::class)->middleware('auth')->name('home');
Route::fallback(NotFoundResponder::class)->middleware('auth');
