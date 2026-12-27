<?php

declare(strict_types=1);

use App\Http\Middleware\ActAsDriverRun;
use App\Http\Middleware\PolledRoute;
use App\Http\Support\MachineRoute;
use App\Http\Support\SensitiveRoute;
use Domain\Terminals\Http\Controllers\CheckMachineNetworkController;
use Domain\Terminals\Http\Controllers\ChooseSettingsMenuController;
use Domain\Terminals\Http\Controllers\ChooseStartMenuController;
use Domain\Terminals\Http\Controllers\ChooseTransferMenuController;
use Domain\Terminals\Http\Controllers\ConnectMachineController;
use Domain\Terminals\Http\Controllers\EndTerminalChatController;
use Domain\Terminals\Http\Controllers\OfferMachineController;
use Domain\Terminals\Http\Controllers\OpenMachineSnapshotController;
use Domain\Terminals\Http\Controllers\ReconnectTerminalChatController;
use Domain\Terminals\Http\Controllers\ReportMachineController;
use Domain\Terminals\Http\Controllers\RequestTerminalChatContinuationController;
use Domain\Terminals\Http\Controllers\ShowClientCommitController;
use Domain\Terminals\Http\Controllers\ShowClientFilesController;
use Domain\Terminals\Http\Controllers\ShowConnectionMenuController;
use Domain\Terminals\Http\Controllers\ShowContextWindowController;
use Domain\Terminals\Http\Controllers\ShowMachineLineController;
use Domain\Terminals\Http\Controllers\ShowProfileMenuController;
use Domain\Terminals\Http\Controllers\ShowProjectFilesMenuController;
use Domain\Terminals\Http\Controllers\ShowSettingsMenuController;
use Domain\Terminals\Http\Controllers\ShowStartMenuController;
use Domain\Terminals\Http\Controllers\ShowTerminalChatsMenuController;
use Domain\Terminals\Http\Controllers\ShowTransferMenuController;
use Domain\Terminals\Http\Controllers\SignTerminalChatController;
use Domain\Terminals\Http\Controllers\StartTerminalSessionController;
use Domain\Terminals\Http\Controllers\SweepTerminalCommandsController;
use Domain\Terminals\Http\Controllers\TakeAgentLoginController;
use Domain\Terminals\Http\Controllers\TakeTerminalProcessWorkController;
use Domain\Terminals\Http\Controllers\TakeWaitingAgentsController;
use Domain\Terminals\Http\Controllers\WakeTerminalDriverController;
use Domain\Terminals\Http\Controllers\WithdrawTerminalChatContinuationController;
use Domain\Terminals\Http\Middleware\LinkedFolderThrottleMiddleware;
use Domain\Terminals\Http\Middleware\StopWorkOfEndedRunMiddleware;
use Domain\Terminals\Http\Middleware\UndrawableScreenMiddleware;
use Domain\Terminals\Menus\ConnectionMenu;
use Domain\Terminals\Menus\ProjectFilesMenu;
use Domain\Terminals\Menus\StartMenuTab;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Support\Facades\Route;

Route::post('/settings/machines/line', OfferMachineController::class)
    ->middleware(['auth', 'throttle:10,1'])
    ->defaults(SensitiveRoute::DEFAULT, true)
    ->name('machines.offer');

Route::get('/connect/{code}', ShowMachineLineController::class)
    ->where('code', '[a-f0-9]{12}')
    ->withoutMiddleware(['auth', PreventRequestForgery::class, ...MachineRoute::BROWSER_MIDDLEWARE])
    ->middleware(['throttle:10,1', 'cache.headers:no_store'])
    ->defaults(SensitiveRoute::DEFAULT, true)
    ->name('machines.line');

Route::post('/machines/connect', ConnectMachineController::class)
    ->withoutMiddleware(['auth', PreventRequestForgery::class, ...MachineRoute::BROWSER_MIDDLEWARE])
    ->middleware(['throttle:10,1', 'cache.headers:no_store'])
    ->defaults(SensitiveRoute::DEFAULT, true)
    ->name('machines.connect');

Route::post('/machines/next', ReportMachineController::class)
    ->withoutMiddleware(['auth', PreventRequestForgery::class, ...MachineRoute::BROWSER_MIDDLEWARE])
    ->middleware(['throttle:240,1', 'cache.headers:no_store'])
    ->defaults(SensitiveRoute::DEFAULT, true)
    ->defaults(PolledRoute::DEFAULT, PolledRoute::UNTIL_WORK)
    ->name('machines.next');

Route::get('/machines/network/check', CheckMachineNetworkController::class)
    ->withoutMiddleware(['auth', PreventRequestForgery::class, ...MachineRoute::BROWSER_MIDDLEWARE])
    ->middleware('cache.headers:no_store')
    ->name('machines.network.check');

// The journal command on the user's machine calls these with its linked folder's key, never with a session. The key is
// checked before any count; a folder reads screens 120 times a minute and sends 60 other requests, counted apart.
Route::withoutMiddleware(['auth', PreventRequestForgery::class])->group(function (): void {
    Route::middleware(LinkedFolderThrottleMiddleware::class.':actions,60')->group(function (): void {
        Route::post('/terminal/sessions', StartTerminalSessionController::class)->name('terminals.sessions');

        Route::post('/terminal/chats/{chat}/continue', RequestTerminalChatContinuationController::class)
            ->name('terminals.chats.continue');

        Route::post('/terminal/chats/{chat}/reconnect', ReconnectTerminalChatController::class)
            ->name('terminals.chats.reconnect');

        Route::post('/terminal/chats/{chat}/withdraw', WithdrawTerminalChatContinuationController::class)
            ->name('terminals.chats.withdraw');

        Route::post('/terminal/menus/v1/start', ChooseStartMenuController::class)
            ->middleware(UndrawableScreenMiddleware::class)
            ->name('terminals.menus.choose');
    });

    // No cache keeps the start screen: it shows the folder's own choices.
    Route::get('/terminal/menus/v1/start', ShowStartMenuController::class)
        ->middleware([
            LinkedFolderThrottleMiddleware::class.':screens,120',
            UndrawableScreenMiddleware::class,
            'cache.headers:no_store',
        ])
        ->name('terminals.menus.start');

    Route::get('/terminal/menus/v1/chats', ShowTerminalChatsMenuController::class)
        ->middleware([
            LinkedFolderThrottleMiddleware::class.':screens,120',
            UndrawableScreenMiddleware::class,
            'cache.headers:no_store',
        ])
        ->name('terminals.menus.chats');

    Route::get('/terminal/client', ShowClientCommitController::class)
        ->middleware([LinkedFolderThrottleMiddleware::class.':screens,120', 'cache.headers:no_store'])
        ->name('terminals.client');

    Route::get('/terminal/client/files', ShowClientFilesController::class)
        ->middleware([LinkedFolderThrottleMiddleware::class.':actions,60', 'cache.headers:no_store'])
        ->name('terminals.client.files');

    Route::get('/terminal/menus/v1/connection', ShowConnectionMenuController::class)
        ->middleware(StartMenuTab::MIDDLEWARE)
        ->name(ConnectionMenu::ROUTE);

    Route::get('/terminal/menus/v1/project-files', ShowProjectFilesMenuController::class)
        ->middleware(StartMenuTab::MIDDLEWARE)
        ->name(ProjectFilesMenu::ROUTE);

    Route::get('/terminal/menus/v1/transfers/{transfer}', ShowTransferMenuController::class)
        ->middleware(StartMenuTab::MIDDLEWARE)
        ->name('terminals.menus.transfer');

    Route::post('/terminal/menus/v1/transfers/{transfer}', ChooseTransferMenuController::class)
        ->middleware(StartMenuTab::MIDDLEWARE)
        ->name('terminals.menus.transfer-choose');

    Route::get('/terminal/menus/v1/profiles', ShowProfileMenuController::class)
        ->middleware(StartMenuTab::MIDDLEWARE)
        ->name('terminals.menus.profiles');
});

// The waiter beside a driver in a terminal asks, with the run's token, whether work waits for the driver's agent. That
// of a run that ended still gets the stops of what the run left there.
Route::withoutMiddleware(['auth', PreventRequestForgery::class, ...MachineRoute::BROWSER_MIDDLEWARE])->middleware([StopWorkOfEndedRunMiddleware::class, ActAsDriverRun::class])->group(function (): void {
    Route::post('/hooks/journal/wake', WakeTerminalDriverController::class)
        ->defaults(PolledRoute::DEFAULT, PolledRoute::UNTIL_WORK)
        ->name('terminals.wake');

    Route::post('/hooks/journal/processes', TakeTerminalProcessWorkController::class)
        ->defaults(PolledRoute::DEFAULT, PolledRoute::BY_TERMINAL)
        ->name('terminals.processes');
});

Route::withoutMiddleware([
    'auth',
    PreventRequestForgery::class,
    ...MachineRoute::BROWSER_MIDDLEWARE,
])->middleware(ActAsDriverRun::class)->group(function (): void {
    Route::post('/machines/snapshots', OpenMachineSnapshotController::class)
        ->middleware('cache.headers:no_store')
        ->name('machines.snapshots');

    /**
     * @deprecated Older terminal bundles keep using these addresses until their chats close.
     */
    Route::post('/hooks/journal/terminal-wake', [WakeTerminalDriverController::class, 'once'])
        ->defaults(PolledRoute::DEFAULT, PolledRoute::BY_TERMINAL);

    Route::post('/hooks/journal/terminal-processes', [TakeTerminalProcessWorkController::class, 'legacy'])
        ->defaults(PolledRoute::DEFAULT, PolledRoute::BY_TERMINAL);

    Route::post('/hooks/journal/terminal-subagents', TakeWaitingAgentsController::class)
        ->defaults(PolledRoute::DEFAULT, PolledRoute::BY_TERMINAL)
        ->name('terminals.subagents');

    Route::post('/hooks/journal/terminal-commands', SweepTerminalCommandsController::class)
        ->defaults(PolledRoute::DEFAULT, PolledRoute::BY_TERMINAL)
        ->name('terminals.commands');

    Route::post('/terminal/sessions/login', TakeAgentLoginController::class)->name('terminals.login');

    Route::post('/terminal/sessions/context-window', ShowContextWindowController::class)->name('terminals.context_window');

    Route::post('/terminal/sessions/sign', SignTerminalChatController::class)
        ->defaults(PolledRoute::DEFAULT, PolledRoute::BY_CONTAINER)
        ->name('terminals.sign');

    // The same files for a terminal that runs, which has the token of its run and not always a linked folder.
    Route::get('/hooks/journal/client-files', ShowClientFilesController::class)
        ->middleware('cache.headers:no_store')
        ->name('terminals.run.client-files');

    Route::get('/terminal/menus/v1/settings', ShowSettingsMenuController::class)
        ->middleware([UndrawableScreenMiddleware::class, 'cache.headers:no_store'])
        ->name('terminals.menus.settings');

    Route::post('/terminal/menus/v1/settings', ChooseSettingsMenuController::class)
        ->middleware(UndrawableScreenMiddleware::class)
        ->name('terminals.menus.settings-choose');
});

// The launcher ends its own run when the driver closes, also a run that already ended, so closing twice succeeds.
Route::withoutMiddleware(['auth', PreventRequestForgery::class])->group(function (): void {
    Route::post('/terminal/sessions/end', EndTerminalChatController::class)->name('terminals.end');
});
