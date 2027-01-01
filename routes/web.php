<?php

declare(strict_types=1);

use App\Http\Controllers\Accounts\CancelAccountLoginController;
use App\Http\Controllers\Accounts\DeleteAccountController;
use App\Http\Controllers\Accounts\ShareAccountController;
use App\Http\Controllers\Accounts\StartAccountLoginController;
use App\Http\Controllers\Accounts\SubmitAccountLoginCodeController;
use App\Http\Controllers\Accounts\UpdateAccountController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\Hooks\FileChangeAccessController;
use App\Http\Controllers\Hooks\FileChangesController;
use App\Http\Controllers\Hooks\HookController;
use App\Http\Controllers\Hooks\RunTextController;
use App\Http\Controllers\Hooks\ShellLineReportController;
use App\Http\Controllers\Hooks\ShellSegmentController;
use App\Http\Controllers\Hooks\ShellSegmentOutputController;
use App\Http\Controllers\Passwords\ConfirmPasswordController;
use App\Http\Controllers\Publishing\PublishAgentFilesController;
use App\Http\Controllers\ReadTabController;
use App\Http\Controllers\Records\DownloadRecordController;
use App\Http\Controllers\Records\EndShareController;
use App\Http\Controllers\Records\IssueShareController;
use App\Http\Controllers\Records\OpenShareRecordController;
use App\Http\Controllers\Records\PreviewShareController;
use App\Http\Controllers\Records\ReturnToShareController;
use App\Http\Controllers\Records\ShowShareController;
use App\Http\Controllers\Records\UpdateShareController;
use App\Http\Controllers\RunReaderActionController;
use App\Http\Controllers\Settings\ApplyResourcesController;
use App\Http\Controllers\Settings\OpenDomainSettingsController;
use App\Http\Controllers\Settings\RequestExtensionDataDeletionController;
use App\Http\Controllers\Settings\RequestExtensionInstallController;
use App\Http\Controllers\Settings\RequestExtensionUninstallController;
use App\Http\Controllers\Settings\RequestFactoryResetController;
use App\Http\Controllers\Settings\RequestUninstallController;
use App\Http\Controllers\Settings\RequestUpdateController;
use App\Http\Controllers\Settings\ResetSettingController;
use App\Http\Controllers\Settings\ShowExtensionScreenshotController;
use App\Http\Controllers\Settings\StopExtensionLookupController;
use App\Http\Controllers\Settings\UpdateSettingController;
use App\Http\Controllers\Setup\CompleteSetupController;
use App\Http\Controllers\Setup\ConfirmTwoStepController;
use App\Http\Controllers\Setup\CreateFirstUserController;
use App\Http\Controllers\Setup\EnableTwoStepController;
use App\Http\Controllers\Setup\OpenSetupController;
use App\Http\Controllers\Setup\RecordSetupProgressController;
use App\Http\Controllers\Setup\SaveSetupCodeController;
use App\Http\Controllers\Setup\SaveSetupEmailController;
use App\Http\Controllers\Setup\SaveSetupNameController;
use App\Http\Controllers\ShowInstallerController;
use App\Http\Controllers\ShowProcessProgressController;
use App\Http\Controllers\ShowSenderController;
use App\Http\Controllers\SignIn\ConfirmSignInCodeController;
use App\Http\Controllers\SignIn\SignInController;
use App\Http\Controllers\SignIn\SignOutController;
use App\Http\Controllers\Texts\AddTextFileController;
use App\Http\Controllers\Texts\ShowTextFileController;
use App\Http\Controllers\Users\AddUserController;
use App\Http\Controllers\Users\ChangeUserRoleController;
use App\Http\Controllers\Users\DeleteUserController;
use App\Http\Controllers\Users\JoinAsUserController;
use App\Http\Middleware\ActAsDriverRun;
use App\Http\Middleware\AnswerBeforeDisplays;
use App\Http\Middleware\AnswerOwnPageOnly;
use App\Http\Middleware\FirstAccountGuard;
use App\Http\Middleware\HandleWaitingHooks;
use App\Http\Middleware\HookTimeRecorder;
use App\Http\Middleware\OwnerGuard;
use App\Http\Middleware\PolledRoute;
use App\Http\Middleware\RunConfirmedRequest;
use App\Http\Middleware\ServedRequestRecorder;
use App\Http\Middleware\SettingGuard;
use App\Http\Middleware\SignInThrottle;
use App\Http\Middleware\TwoStepSetupGuard;
use App\Http\Responses\NotFoundResponder;
use App\Http\Support\MachineRoute;
use App\Http\Support\SensitiveRoute;
use Illuminate\Foundation\Http\Middleware\ConvertEmptyStringsToNull;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Http\Middleware\TrimStrings;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

Route::post('/login', SignInController::class)
    ->middleware(['guest', SignInThrottle::class.':email,tries'])
    ->defaults(SensitiveRoute::DEFAULT, true)
    ->name('login.store');

Route::post('/login/code', ConfirmSignInCodeController::class)->middleware([
    'guest',
    SignInThrottle::class.':code,code',
])->defaults(SensitiveRoute::DEFAULT, true)->name('login.code.store');

Route::post('/logout', SignOutController::class)->middleware('auth')->name('logout');
Route::post(RunConfirmedRequest::ADDRESS, ConfirmPasswordController::class)->middleware([
    'auth',
    SignInThrottle::class.':password,password',
])->defaults(SensitiveRoute::DEFAULT, true)->name('password.confirm');
Route::post('/actions/{command}/{target?}', RunReaderActionController::class)->middleware('auth')->name('actions.run');
Route::post('/settings/updates/request', RequestUpdateController::class)->middleware(['auth', OwnerGuard::class])->name('settings.updates.request');
Route::post('/settings/uninstall', RequestUninstallController::class)
    ->middleware(['auth', OwnerGuard::class])
    ->name('settings.uninstall');
Route::post('/settings/factory-reset', RequestFactoryResetController::class)
    ->middleware(['auth', OwnerGuard::class])
    ->defaults(SensitiveRoute::DEFAULT, true)
    ->name('settings.factory-reset');
Route::post('/settings/extensions/stop-look', StopExtensionLookupController::class)
    ->middleware(['auth', OwnerGuard::class])
    ->name('settings.extensions.stop-look');
Route::get('/settings/extensions/versions/{version}/screenshots/{screenshot}', ShowExtensionScreenshotController::class)
    ->middleware(['auth', OwnerGuard::class])
    ->name('settings.extensions.screenshot');
Route::post('/settings/extensions/versions/{version}/install', RequestExtensionInstallController::class)
    ->middleware(['auth', OwnerGuard::class])
    ->name('settings.extensions.install');
Route::post('/settings/extensions/{extension}/uninstall', RequestExtensionUninstallController::class)
    ->middleware(['auth', OwnerGuard::class])
    ->name('settings.extensions.uninstall');
Route::post('/settings/extensions/{extension}/delete-data', RequestExtensionDataDeletionController::class)
    ->middleware(['auth', OwnerGuard::class])
    ->name('settings.extensions.delete-data');
Route::post('/users', AddUserController::class)->middleware(['auth', OwnerGuard::class])->name('users.store');
Route::post('/users/{user}/role', ChangeUserRoleController::class)->middleware(['auth', OwnerGuard::class])->name('users.role');
Route::post('/users/{user}/delete', DeleteUserController::class)->middleware(['auth', OwnerGuard::class])->name('users.delete');
Route::post('/join/{user}', JoinAsUserController::class)->middleware(['guest', 'signed:relative'])->defaults(SensitiveRoute::DEFAULT, true)->name('join.store');
Route::post('/settings/resources/apply', ApplyResourcesController::class)->middleware(['auth', OwnerGuard::class])->name('settings.resources.apply');
Route::post('/settings/{setting}', UpdateSettingController::class)->middleware(['auth', SettingGuard::class])->name('settings.update');
Route::post('/settings/{setting}/reset', ResetSettingController::class)->middleware(['auth', SettingGuard::class])->name('settings.reset');
Route::get('/settings/{domain}', OpenDomainSettingsController::class)->middleware('auth')->fallback()->name('settings.domain');
Route::post('/publications', PublishAgentFilesController::class)->middleware('auth')->name('publications.store');
Route::get('/processes/progress', ShowProcessProgressController::class)->middleware('auth')->name('processes.progress');

Route::get('/setup/open/{code}', OpenSetupController::class)->middleware('guest')->defaults(SensitiveRoute::DEFAULT, true)->name('setup.open');
Route::post('/setup/code', SaveSetupCodeController::class)->middleware([
    'guest',
    FirstAccountGuard::class,
    SignInThrottle::class.':code,code',
])->defaults(SensitiveRoute::DEFAULT, true)->name('setup.code.store');
Route::post('/setup/name', SaveSetupNameController::class)->middleware([
    'guest',
    FirstAccountGuard::class,
])->name('setup.name.store');

Route::post('/setup/email', SaveSetupEmailController::class)->middleware([
    'guest',
    FirstAccountGuard::class,
])->name('setup.email.store');

Route::post('/setup', CreateFirstUserController::class)->middleware([
    'guest',
    FirstAccountGuard::class,
])->name('setup.store');
Route::post('/setup/security', EnableTwoStepController::class)->middleware(['auth', TwoStepSetupGuard::class])->name('setup.security.store');
Route::post('/setup/scan', ConfirmTwoStepController::class)->middleware(['auth', TwoStepSetupGuard::class])->name('setup.scan.store');
Route::post('/setups/{setup}', RecordSetupProgressController::class)->middleware('auth')->name('setups.update');
Route::get('/setups/{setup}/done', CompleteSetupController::class)->middleware('auth')->name('setups.done');
Route::post('/accounts/logins', StartAccountLoginController::class)->middleware('auth')->name('accounts.logins.store');
Route::post('/accounts/logins/{login}/code', SubmitAccountLoginCodeController::class)
    ->middleware('auth')
    ->defaults(SensitiveRoute::DEFAULT, true)
    ->name('accounts.logins.code');
Route::post('/accounts/logins/{login}/cancel', CancelAccountLoginController::class)->middleware('auth')->name('accounts.logins.cancel');
Route::post('/actions/UpdateAccountCommand/{target}', UpdateAccountController::class)
    ->middleware('auth')
    ->missing(static fn () => throw new NotFoundHttpException());
Route::post('/actions/ShareAccountCommand/{target}', ShareAccountController::class)
    ->middleware('auth')
    ->missing(static fn () => throw new NotFoundHttpException());
Route::post('/actions/DeleteAccountCommand/{target}', DeleteAccountController::class)
    ->middleware('auth')
    ->missing(static fn () => throw new NotFoundHttpException());

// A driver calls these, with no form, no cookie and no session; its text is read exactly as it was sent.
Route::withoutMiddleware([
    PreventRequestForgery::class,
    TrimStrings::class,
    ConvertEmptyStringsToNull::class,
    ...MachineRoute::BROWSER_MIDDLEWARE,
])
    ->group(function (): void {
        Route::post('/hooks/{provider}', HookController::class)
            ->middleware([
                ActAsDriverRun::class,
                HandleWaitingHooks::class,
                AnswerBeforeDisplays::class,
                HookTimeRecorder::class,
            ])
            ->name('hooks');

        Route::post('/shell-segments/line', ShellLineReportController::class)
            ->defaults(PolledRoute::DEFAULT, PolledRoute::BY_CONTAINER)
            ->name('shell-segments.line');

        Route::post('/shell-segments/{segment}', ShellSegmentController::class)
            ->defaults(PolledRoute::DEFAULT, PolledRoute::BY_CONTAINER)
            ->name('shell-segments');

        Route::post('/shell-segments/{segment}/output', ShellSegmentOutputController::class)
            ->defaults(PolledRoute::DEFAULT, PolledRoute::BY_CONTAINER)
            ->name('shell-segments.output');

        Route::get('/file-changes', FileChangeAccessController::class)
            ->middleware(ActAsDriverRun::ALSO_ENDED)
            ->name('file-changes.access');

        Route::post('/file-changes', FileChangesController::class)
            ->middleware(ActAsDriverRun::ALSO_ENDED)
            ->name('file-changes');

        Route::post('/run-texts', RunTextController::class)->middleware(ActAsDriverRun::class)->name('run-texts');
    });

Route::get('/records/{type}/{id}/download', DownloadRecordController::class)->middleware('auth')->name('records.download');
Route::get('/records/{type}/{id}/share-return', ReturnToShareController::class)->middleware('auth')->name('records.share-return');
Route::post('/share', OpenShareRecordController::class)
    ->middleware(['auth', AnswerOwnPageOnly::class])
    ->withoutMiddleware(ServedRequestRecorder::class)
    ->defaults(SensitiveRoute::DEFAULT, true)
    ->name('records.share');
Route::post('/share/preview', PreviewShareController::class)
    ->middleware(['auth', AnswerOwnPageOnly::class])
    ->withoutMiddleware(ServedRequestRecorder::class)
    ->defaults(SensitiveRoute::DEFAULT, true)
    ->name('records.share.preview');
Route::post('/share/issue', IssueShareController::class)
    ->middleware(['auth', AnswerOwnPageOnly::class])
    ->withoutMiddleware(ServedRequestRecorder::class)
    ->defaults(SensitiveRoute::DEFAULT, true)
    ->name('records.share.issue');
Route::post('/share/show', ShowShareController::class)
    ->middleware(['auth', AnswerOwnPageOnly::class])
    ->withoutMiddleware(ServedRequestRecorder::class)
    ->defaults(SensitiveRoute::DEFAULT, true)
    ->name('records.share.show');
Route::post('/share/update', UpdateShareController::class)
    ->middleware(['auth', AnswerOwnPageOnly::class])
    ->withoutMiddleware(ServedRequestRecorder::class)
    ->defaults(SensitiveRoute::DEFAULT, true)
    ->name('records.share.update');
// Ending carries no secret, so it is not held back while an update runs.
Route::post('/share/end', EndShareController::class)
    ->middleware(['auth', AnswerOwnPageOnly::class])
    ->withoutMiddleware(ServedRequestRecorder::class)
    ->name('records.share.end');

Route::prefix('/uploads/texts/{type}/{record}')->middleware('auth')->group(function (): void {
    Route::post('/', AddTextFileController::class)->name('texts.files.add');

    Route::get('/{folder}/{name}', ShowTextFileController::class)
        ->where([
            'folder' => '[0-9a-z]{26}',
            'name' => '[a-z0-9-]+(\.[a-z0-9-]+)?',
        ])
        ->name('texts.files.show');
});

Route::get('/', HomeController::class)->middleware('auth')->name('home');

// The front door asks this before it takes a large form or file, with the headers of its sender alone.
Route::get('/sender', ShowSenderController::class)->name('sender.show');

// The one line a user runs on a machine fetches its script here, with no session: its one-time code is its only way in.
Route::get('/install/{code}', ShowInstallerController::class)
    ->where('code', '[a-f0-9]{12}')
    ->withoutMiddleware([PreventRequestForgery::class, ...MachineRoute::BROWSER_MIDDLEWARE])
    ->middleware(['throttle:30,1,installer', 'cache.headers:no_store'])
    ->defaults(SensitiveRoute::DEFAULT, true)
    ->name('installer.show');

Route::get('/tab', ReadTabController::class)->middleware('auth')->name('tab.read');
Route::fallback(NotFoundResponder::class)->middleware('auth');
