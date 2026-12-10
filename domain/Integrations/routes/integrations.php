<?php

declare(strict_types=1);

use App\Deprecated\Accounts\Models\Account;
use App\Deprecated\Http\Handover\OneTimeCode;
use App\Deprecated\Http\Navigation\DeclaredPageCatalogue;
use Domain\Integrations\Enums\IntegrationProvider;
use Domain\Integrations\Http\Controllers\CancelGithubCloneController;
use Domain\Integrations\Http\Controllers\CancelGithubDeviceLoginController;
use Domain\Integrations\Http\Controllers\ConnectGithubTokenController;
use Domain\Integrations\Http\Controllers\ConnectLocalGithubController;
use Domain\Integrations\Http\Controllers\DisconnectGithubController;
use Domain\Integrations\Http\Controllers\GithubCloneRelayController;
use Domain\Integrations\Http\Controllers\GithubHandoverScriptController;
use Domain\Integrations\Http\Controllers\HandOverGithubLoginController;
use Domain\Integrations\Http\Controllers\ImportGithubRepositoryController;
use Domain\Integrations\Http\Controllers\IntegrationsController;
use Domain\Integrations\Http\Controllers\IssueGithubHandoverController;
use Domain\Integrations\Http\Controllers\PollGithubDeviceLoginController;
use Domain\Integrations\Http\Controllers\StartGithubDeviceLoginController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', 'journal.user', 'journal.domain:Integrations'])->group(function (): void {
    Route::get('integrations', IntegrationsController::class)
        ->name('integrations.list')
        ->middleware('can:read,'.Account::class)
        ->defaults(DeclaredPageCatalogue::PAGE_MARK, true);

    Route::get('integrations/{integration}', IntegrationsController::class)
        ->whereIn('integration', array_column(IntegrationProvider::cases(), 'value'))
        ->name('integrations.integration')
        ->middleware('can:read,'.Account::class);

    Route::post('integrations/github/token', ConnectGithubTokenController::class)
        ->name('integrations.github-token')
        ->middleware(['can:read,'.Account::class, 'throttle:6,1']);

    Route::post('integrations/github/local-cli', ConnectLocalGithubController::class)
        ->name('integrations.github-local-cli')
        ->middleware(['can:read,'.Account::class, 'throttle:6,1']);

    Route::post('integrations/github/sign-in', StartGithubDeviceLoginController::class)
        ->name('integrations.github-sign-in')
        ->middleware(['can:read,'.Account::class, 'throttle:6,1'])->block();

    Route::post('integrations/github/sign-in/poll', PollGithubDeviceLoginController::class)
        ->name('integrations.github-sign-in-poll')
        ->middleware(['can:read,'.Account::class, 'throttle:30,1'])->block();

    Route::post('integrations/github/sign-in/cancel', CancelGithubDeviceLoginController::class)
        ->name('integrations.github-sign-in-cancel')
        ->middleware(['can:read,'.Account::class, 'throttle:30,1'])->block();

    Route::post('integrations/github/handovers', IssueGithubHandoverController::class)
        ->name('integrations.github-handovers')
        ->middleware(['can:read,'.Account::class, 'throttle:10,1']);

    Route::post('integrations/github/imports', ImportGithubRepositoryController::class)
        ->name('integrations.github-imports')
        ->middleware(['can:read,'.Account::class, 'throttle:10,1']);

    Route::post('integrations/github/imports/{import}/cancel', CancelGithubCloneController::class)
        ->whereUlid('import')
        ->name('integrations.github-cancel-import')
        ->middleware('can:read,'.Account::class);

    Route::post('integrations/github/disconnect', DisconnectGithubController::class)
        ->name('integrations.github-disconnect')
        ->middleware('can:read,'.Account::class);
});

// A GitHub handover's one line fetches its script by its one-time code, the only name it is served under.
Route::get('integrations/github/{code}.sh', GithubHandoverScriptController::class)
    ->where('code', OneTimeCode::PATTERN)
    ->name('integrations.github-handover-script')
    ->middleware(['journal.domain:Integrations', 'throttle:30,1']);

// A handover's script hands the login over with its one-time code alone: no session, cookie or CSRF token.
Route::post('integrations/github/handover', HandOverGithubLoginController::class)
    ->name('integrations.github-handover')
    ->middleware(['journal.domain:Integrations', 'throttle:20,1']);

// A clone reads its repository through the journal with its one-clone credential alone: the two Git reads, nothing else.
Route::get('integrations/github/clones/{import}/repository.git/info/refs', [
    GithubCloneRelayController::class,
    'advertisement',
])
    ->name('integrations.github-clone-advertisement')
    ->middleware(['journal.domain:Integrations', 'throttle:60,1']);

Route::post('integrations/github/clones/{import}/repository.git/git-upload-pack', [
    GithubCloneRelayController::class,
    'pack',
])
    ->name('integrations.github-clone-pack')
    ->middleware(['journal.domain:Integrations', 'throttle:60,1']);
