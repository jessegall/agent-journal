<?php

declare(strict_types=1);
use App\Http\Middleware\MachineRoute;
use App\Http\Middleware\SensitiveRoute;
use Domain\Chat\Http\Middleware\GuardChat;
use Domain\Integrations\Http\Controllers\AllowAllActionsInChatController;
use Domain\Integrations\Http\Controllers\ApproveChangeController;
use Domain\Integrations\Http\Controllers\ApproveServiceController;
use Domain\Integrations\Http\Controllers\ChooseChatGithubAccountController;
use Domain\Integrations\Http\Controllers\ChooseGithubAccountSetupController;
use Domain\Integrations\Http\Controllers\ChooseGithubRepositorySetupController;
use Domain\Integrations\Http\Controllers\ConnectGithubTokenSetupController;
use Domain\Integrations\Http\Controllers\CreateRepositoryImportSetupController;
use Domain\Integrations\Http\Controllers\DeleteIntegrationAccountController;
use Domain\Integrations\Http\Controllers\FinishRemoteSignInController;
use Domain\Integrations\Http\Controllers\ReadProposedServiceController;
use Domain\Integrations\Http\Controllers\ReadServiceController;
use Domain\Integrations\Http\Controllers\RelayGitController;
use Domain\Integrations\Http\Controllers\RelayGithubApiController;
use Domain\Integrations\Http\Controllers\RenewConnectCodeController;
use Domain\Integrations\Http\Controllers\RenewIntegrationAccountController;
use Domain\Integrations\Http\Controllers\ReviewProposalController;
use Domain\Integrations\Http\Controllers\SaveServiceController;
use Domain\Integrations\Http\Controllers\ShowCloneCredentialsController;
use Domain\Integrations\Http\Controllers\ShowConnectScriptController;
use Domain\Integrations\Http\Controllers\ShowPushCredentialsController;
use Domain\Integrations\Http\Controllers\StartRemoteSignInController;
use Domain\Integrations\Http\Controllers\StartSignInAgainController;
use Domain\Integrations\Http\Controllers\StopAllowingAllActionsInChatController;
use Domain\Integrations\Http\Controllers\StopUsingChatGithubAccountController;
use Domain\Integrations\Http\Controllers\StoreIntegrationTokenController;
use Domain\Integrations\Http\Controllers\StoreServiceSignInController;
use Domain\Integrations\Http\Controllers\UndoIntegrationVersionController;
use Domain\Integrations\Http\Controllers\UpdateIntegrationAccountController;
use Domain\Integrations\Http\Middleware\ActAsGitCaller;
use Domain\Integrations\Http\Middleware\ActAsGithubCaller;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

// The connect script runs on the user's own machine with no session: the one-time code is its only way in.
Route::get('/github/{code}', ShowConnectScriptController::class)
    ->where('code', '[0-9a-f]{12}')
    ->withoutMiddleware(['auth'])
    ->middleware('throttle:30,1,integrations-script')
    ->defaults(SensitiveRoute::DEFAULT, true)
    ->name('integrations.script');

Route::post('/integrations/imports/credentials', ShowCloneCredentialsController::class)
    ->withoutMiddleware(['auth', PreventRequestForgery::class])
    ->middleware('throttle:60,1,integrations-imports-credentials')
    ->defaults(SensitiveRoute::DEFAULT, true)
    ->name('integrations.imports.credentials');

Route::post('/integrations/publications/credentials', ShowPushCredentialsController::class)
    ->withoutMiddleware(['auth', PreventRequestForgery::class])
    ->middleware('throttle:60,1,integrations-publications-credentials')
    ->defaults(SensitiveRoute::DEFAULT, true)
    ->name('integrations.publications.credentials');

// Git in an agent's container reaches GitHub here with the token of its run; the journal adds the login itself.
Route::middleware([ActAsGitCaller::class, 'throttle:120,1,git-relay'])
    ->withoutMiddleware(['auth', PreventRequestForgery::class, ...MachineRoute::BROWSER_MIDDLEWARE])
    ->group(static function (): void {
        $parts = [
            'owner' => '[A-Za-z0-9_-]+',
            'repository' => '[A-Za-z0-9._-]+',
            'operation' => 'info/refs|git-upload-pack|git-receive-pack',
        ];

        Route::get('/git/github/{owner}/{repository}/{operation}', [RelayGitController::class, 'discover'])
            ->where($parts)
            ->defaults(SensitiveRoute::DEFAULT, true)
            ->name('integrations.git.relay');

        Route::post('/git/github/{owner}/{repository}/{operation}', [RelayGitController::class, 'transfer'])
            ->where($parts)
            ->defaults(SensitiveRoute::DEFAULT, true)
            ->name('integrations.git.transfer');
    });

// What the GitHub command line in a container sends to GitHub's own names; the front door writes the name before the
// path (.docker/web/Caddyfile). No owner on GitHub has a dot in its name, so no repository has this address.
Route::middleware([ActAsGithubCaller::class, 'throttle:600,1,github-api'])
    ->withoutMiddleware(['auth', PreventRequestForgery::class, ...MachineRoute::BROWSER_MIDDLEWARE])
    ->any('/git/github/{host}/{path?}', RelayGithubApiController::class)
    ->where('host', 'api\.github\.com|uploads\.github\.com')
    ->where('path', '.*')
    ->defaults(SensitiveRoute::DEFAULT, true)
    ->name('integrations.github.relay');

Route::post('/integrations/github/connect', UpdateIntegrationAccountController::class)
    ->withoutMiddleware(['auth', PreventRequestForgery::class])
    ->middleware('throttle:20,1,integrations-connect')
    ->defaults(SensitiveRoute::DEFAULT, true)
    ->name('integrations.connect');
// The address is signed with the reads the page showed; a fresh token of the same account approves them.
Route::post('/integrations/{integration}/approve', RenewIntegrationAccountController::class)
    ->middleware(['signed', 'throttle:20,1'])
    ->defaults(SensitiveRoute::DEFAULT, true)
    ->name('integrations.approve.store');

// The address is signed with the service, the waiting account and the reads the page showed.
Route::post('/integrations/connect/{provider}/{integration?}', StoreIntegrationTokenController::class)
    ->middleware(['signed', 'throttle:20,1'])
    ->defaults(SensitiveRoute::DEFAULT, true)
    ->name('integrations.token.store');

// A service from a spec or an MCP address: read, signed in to, reviewed and then saved. What is typed may hold a key.
Route::post('/integrations/services/{source}/read/{integration?}', ReadServiceController::class)
    ->middleware('throttle:30,1')
    ->name('integrations.services.read');
Route::post('/integrations/services/{draft}/read-proposed', ReadProposedServiceController::class)
    ->middleware('throttle:30,1')
    ->name('integrations.services.read-proposed');
Route::post('/integrations/services/{draft}/sign-in', StoreServiceSignInController::class)
    ->middleware('throttle:20,1')
    ->defaults(SensitiveRoute::DEFAULT, true)
    ->name('integrations.services.sign-in');
Route::post('/integrations/services/{draft}/remote-sign-in', StartRemoteSignInController::class)
    ->middleware('throttle:20,1')
    ->defaults(SensitiveRoute::DEFAULT, true)
    ->name('integrations.services.remote-sign-in');
Route::post('/integrations/services/{draft}/save', SaveServiceController::class)
    ->name('integrations.services.save');
Route::post('/integrations/services/{draft}/approve', ApproveServiceController::class)
    ->name('integrations.services.approve');
Route::post('/integrations/services/{draft}/approve-change', ApproveChangeController::class)
    ->name('integrations.services.approve-change');
Route::post('/integrations/proposals/{proposal}/review', ReviewProposalController::class)
    ->middleware('throttle:30,1')
    ->name('integrations.proposals.review');
Route::post('/integrations/{integration}/sign-in-again', StartSignInAgainController::class)
    ->name('integrations.sign-in-again');
Route::post('/integrations/{integration}/versions/{version}/undo', UndoIntegrationVersionController::class)
    ->whereNumber('version')
    ->name('integrations.versions.undo');
Route::get('/integrations/remote-sign-in/return', FinishRemoteSignInController::class)
    ->defaults(SensitiveRoute::DEFAULT, true)
    ->name('integrations.remote-sign-in.return');

Route::post('/setup/github/account', ConnectGithubTokenSetupController::class)
    ->defaults(SensitiveRoute::DEFAULT, true)
    ->name('setup.connect.github.account.store');
Route::post(
    '/setup/github/repositories',
    CreateRepositoryImportSetupController::class,
)->name('setup.connect.github.repositories.store');
Route::post(
    '/setup/github/account/{integration}',
    ChooseGithubAccountSetupController::class,
)->name('setup.connect.github.account.choose');
Route::post(
    '/setup/github/account/{integration}/repository',
    ChooseGithubRepositorySetupController::class,
)->name('setup.connect.github.account.repository.choose');
Route::post('/actions/RenewConnectCodeCommand/{target}', RenewConnectCodeController::class)
    ->missing(static fn () => throw new NotFoundHttpException());
Route::post('/actions/DeleteIntegrationAccountCommand/{target}', DeleteIntegrationAccountController::class)
    ->missing(static fn () => throw new NotFoundHttpException());

// The owner of a chat lets its agents do everything with one of their integrations, or makes them ask again.
Route::post('/chats/{inbox}/integrations/{integration}/allow-all', AllowAllActionsInChatController::class)
    ->middleware(GuardChat::class.':'.GuardChat::WRITE)
    ->name('chats.integrations.allow');
Route::post('/chats/{inbox}/integrations/{integration}/ask-owner', StopAllowingAllActionsInChatController::class)
    ->middleware(GuardChat::class.':'.GuardChat::WRITE)
    ->name('chats.integrations.stop');

// The owner of a GitHub account lets the agents of a chat work with it, or takes it from them.
Route::post('/chats/{inbox}/integrations/{integration}/use-github', ChooseChatGithubAccountController::class)
    ->middleware(GuardChat::class.':'.GuardChat::WRITE)
    ->name('chats.integrations.github.use');
Route::post('/chats/{inbox}/integrations/{integration}/leave-github', StopUsingChatGithubAccountController::class)
    ->middleware(GuardChat::class.':'.GuardChat::WRITE)
    ->name('chats.integrations.github.leave');
