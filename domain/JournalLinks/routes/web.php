<?php

declare(strict_types=1);

use App\Http\Support\MachineRoute;
use App\Http\Support\SensitiveRoute;
use Domain\JournalLinks\Http\Controllers\AcceptJournalInviteController;
use Domain\JournalLinks\Http\Controllers\CheckMachineTunnelController;
use Domain\JournalLinks\Http\Controllers\CreateGuestLinkController;
use Domain\JournalLinks\Http\Controllers\CreateJournalInviteController;
use Domain\JournalLinks\Http\Controllers\ExchangeController;
use Domain\JournalLinks\Http\Controllers\GiveLinkFileController;
use Domain\JournalLinks\Http\Controllers\JoinJournalController;
use Domain\JournalLinks\Http\Controllers\KeepLinkFileController;
use Domain\JournalLinks\Http\Controllers\PreviewJournalController;
use Domain\JournalLinks\Http\Controllers\PreviewJournalInviteController;
use Domain\JournalLinks\Http\Controllers\ShowJournalInviteController;
use Domain\JournalLinks\Http\Controllers\ShowTunnelLineController;
use Domain\JournalLinks\Http\Controllers\SignInToTunnelController;
use Domain\JournalLinks\Http\Controllers\TakeTunnelSignInController;
use Domain\JournalLinks\Http\Middleware\ActAsJournalLinkMiddleware;
use Domain\JournalLinks\Http\Middleware\ActForTunnelLineMiddleware;
use Domain\JournalLinks\Http\Middleware\ContractSizeMiddleware;
use Domain\JournalLinks\Support\LinkSecret;
use Illuminate\Foundation\Http\Middleware\ConvertEmptyStringsToNull;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Http\Middleware\TrimStrings;
use Illuminate\Support\Facades\Route;

Route::post('/journal-invites', CreateJournalInviteController::class)
    ->middleware('throttle:20,1,journal-invites')
    ->defaults(SensitiveRoute::DEFAULT, true)
    ->name('journal-invites.store');
Route::post('/chats/{inbox}/guest-links', CreateGuestLinkController::class)
    ->middleware('throttle:30,1,guest-links')
    ->defaults(SensitiveRoute::DEFAULT, true)
    ->name('guest-links.store');
Route::post('/journal-links', JoinJournalController::class)
    ->middleware('throttle:20,1,journal-links')
    ->defaults(SensitiveRoute::DEFAULT, true)
    ->name('journal-links.store');
Route::post('/journal-links/preview', PreviewJournalController::class)
    ->middleware('throttle:60,1,journal-link-preview')
    ->defaults(SensitiveRoute::DEFAULT, true)
    ->name('journal-links.preview');
Route::post('/journal-tunnels/{provider}/sign-in', SignInToTunnelController::class)
    ->middleware('throttle:60,1,journal-tunnels')
    ->defaults(SensitiveRoute::DEFAULT, true)
    ->name('journal-tunnels.sign-in');

// Another journal, a user it gave a link to, or a line in the terminal of an owner calls these signed in nowhere. Its text is read as it was sent.
Route::withoutMiddleware([
    'auth',
    PreventRequestForgery::class,
    TrimStrings::class,
    ConvertEmptyStringsToNull::class,
    ...MachineRoute::BROWSER_MIDDLEWARE,
])
    ->group(function (): void {
        Route::get('/machine-tunnel/check', CheckMachineTunnelController::class)
            ->middleware(['cache.headers:no_store', 'throttle:60,1,machine-tunnel-check'])
            ->name('machine-tunnel.check');

        Route::get('/journal-tunnels/line/{code}', ShowTunnelLineController::class)
            ->where('code', '[0-9a-f]{12}')
            ->middleware(['throttle:30,1,journal-tunnel-line', ActForTunnelLineMiddleware::class])
            ->defaults(SensitiveRoute::DEFAULT, true)
            ->name('journal-tunnels.line');

        Route::post('/journal-tunnels/line', TakeTunnelSignInController::class)
            ->middleware([
                'throttle:20,1,journal-tunnel-line-sign-in',
                ContractSizeMiddleware::class.':64',
                ActForTunnelLineMiddleware::class,
            ])
            ->defaults(SensitiveRoute::DEFAULT, true)
            ->name('journal-tunnels.line.sign-in');

        Route::get('/journal-invites/{code}', ShowJournalInviteController::class)
            ->where('code', LinkSecret::PATTERN)
            ->middleware('throttle:60,1,journal-invite-page')
            ->defaults(SensitiveRoute::DEFAULT, true)
            ->name('journal-invites.show');

        Route::post('/journal-invites/accept', AcceptJournalInviteController::class)
            ->middleware(['throttle:10,1,journal-accept', ContractSizeMiddleware::class.':64'])
            ->defaults(SensitiveRoute::DEFAULT, true)
            ->name('journal-invites.accept');

        Route::post('/journal-invites/preview', PreviewJournalInviteController::class)
            ->middleware(['throttle:30,1,journal-preview', ContractSizeMiddleware::class.':64'])
            ->defaults(SensitiveRoute::DEFAULT, true)
            ->name('journal-invites.preview');

        // Each link has its own limit; this one stops an address that tries keys.
        Route::post('/journal-links/{link}/exchange', ExchangeController::class)
            ->middleware([
                'throttle:600,1,journal-exchange',
                ContractSizeMiddleware::class.':4096',
                ActAsJournalLinkMiddleware::class,
            ])
            ->defaults(SensitiveRoute::DEFAULT, true)
            ->name('journal-links.exchange');

        Route::middleware([
            'throttle:600,1,journal-exchange',
            ContractSizeMiddleware::class.':4096',
            ActAsJournalLinkMiddleware::class,
        ])
            ->group(function (): void {
                Route::post('/journal-links/{link}/files', KeepLinkFileController::class)
                    ->defaults(SensitiveRoute::DEFAULT, true)
                    ->name('journal-links.files.store');

                Route::get('/journal-links/{link}/files/{file}', GiveLinkFileController::class)
                    ->defaults(SensitiveRoute::DEFAULT, true)
                    ->name('journal-links.files.show');
            });
    });
