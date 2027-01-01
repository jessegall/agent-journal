<?php

declare(strict_types=1);

use App\Http\Middleware\AnswerOwnPageOnly;
use App\Http\Middleware\InertiaMiddleware;
use App\Http\Middleware\LimitActionResponse;
use App\Http\Middleware\LoadChildPage;
use App\Http\Middleware\ResumeUnfinishedSetup;
use App\Http\Middleware\ServedRequestRecorder;
use App\Http\Support\SensitiveRoute;
use App\Http\Support\WalledRoute;
use Domain\Artifacts\Http\Controllers\AskToPlayController;
use Domain\Artifacts\Http\Controllers\CheckDesignSystemController;
use Domain\Artifacts\Http\Controllers\CreateDesignSystemController;
use Domain\Artifacts\Http\Controllers\DownloadArtifactController;
use Domain\Artifacts\Http\Controllers\EndLinkController;
use Domain\Artifacts\Http\Controllers\FollowPlayLinkController;
use Domain\Artifacts\Http\Controllers\IssueLinkController;
use Domain\Artifacts\Http\Controllers\OpenPlayPageController;
use Domain\Artifacts\Http\Controllers\OpenPlayScreenController;
use Domain\Artifacts\Http\Controllers\OpenShareController;
use Domain\Artifacts\Http\Controllers\PrepareReleaseController;
use Domain\Artifacts\Http\Controllers\PreviewReleaseController;
use Domain\Artifacts\Http\Controllers\ProbePlayWallController;
use Domain\Artifacts\Http\Controllers\ShowLinkController;
use Domain\Artifacts\Http\Controllers\ShowStillScreenController;
use Domain\Artifacts\Http\Controllers\TurnOnLinksController;
use Domain\Artifacts\Http\Play\PlayWall;
use Domain\Artifacts\Http\ScreenWall;
use Illuminate\Support\Facades\Route;

// A frame shows these addresses: they ask who looks themselves and never lead on, not to signing in either. Every path
// under them passes the wall, which the pattern of the screen makes sure of.
Route::withoutMiddleware([
    'auth',
    ResumeUnfinishedSetup::class,
    InertiaMiddleware::class,
    LoadChildPage::class,
    LimitActionResponse::class,
])->group(static function (): void {
    Route::get('/artifact-screens/{screen?}', ShowStillScreenController::class)
        ->where('screen', '.*')
        ->defaults(WalledRoute::DEFAULT, ScreenWall::class)
        ->defaults(SensitiveRoute::DEFAULT, true)
        ->name('artifacts.screens.show');
});

// The door of Play is another address: it takes no cookie, session or form token, only a one-time code.
Route::withoutMiddleware(['web', 'auth'])->group(static function (): void {
    // Both answer a GET too, with the refusal, so the address never falls through to a page of the journal.
    Route::match(['get', 'post'], '/play', OpenPlayPageController::class)
        ->defaults(WalledRoute::DEFAULT, PlayWall::class)
        ->defaults(SensitiveRoute::DEFAULT, true)
        ->name('artifacts.play.page');

    Route::match(['get', 'post'], '/play/screen', OpenPlayScreenController::class)
        ->defaults(WalledRoute::DEFAULT, PlayWall::class)
        ->defaults(SensitiveRoute::DEFAULT, true)
        ->name('artifacts.play.screen');

    Route::get('/play/probe/{probe}', ProbePlayWallController::class)
        ->whereIn('probe', ['open', 'walled', 'ping'])
        ->defaults(WalledRoute::DEFAULT, PlayWall::class)
        ->name('artifacts.play.probe');
});

Route::get('/artifacts/{artifact}/versions/{version}/download', DownloadArtifactController::class)
    ->whereNumber('version')
    ->name('artifacts.download');

Route::get('/artifacts/{artifact}/versions/{version}/share', OpenShareController::class)
    ->whereNumber('version')
    ->name('artifacts.share');

// Sharing by a link. End is not marked sensitive, so it waits through an update in place of being refused.
Route::middleware(AnswerOwnPageOnly::class)
    ->withoutMiddleware(ServedRequestRecorder::class)
    ->group(static function (): void {
        Route::post('/artifacts/{artifact}/releases', PrepareReleaseController::class)
            ->defaults(SensitiveRoute::DEFAULT, true)
            ->name('artifacts.releases.create');

        Route::post('/artifacts/{artifact}/releases/preview', PreviewReleaseController::class)
            ->defaults(SensitiveRoute::DEFAULT, true)
            ->name('artifacts.releases.preview');

        Route::post('/artifacts/{artifact}/play', AskToPlayController::class)
            ->defaults(SensitiveRoute::DEFAULT, true)
            ->name('artifacts.play.ask');

        Route::post('/artifacts/{artifact}/play/follow', FollowPlayLinkController::class)
            ->defaults(SensitiveRoute::DEFAULT, true)
            ->name('artifacts.play.follow');

        Route::post('/artifacts/{artifact}/links', IssueLinkController::class)
            ->defaults(SensitiveRoute::DEFAULT, true)
            ->name('artifacts.links.issue');

        Route::post('/artifacts/{artifact}/links/turn-on', TurnOnLinksController::class)
            ->defaults(SensitiveRoute::DEFAULT, true)
            ->name('artifacts.links.turn_on');

        Route::post('/artifacts/{artifact}/links/end', EndLinkController::class)->name('artifacts.links.end');

        Route::post('/artifacts/{artifact}/links/show', ShowLinkController::class)
            ->defaults(SensitiveRoute::DEFAULT, true)
            ->name('artifacts.links.show');
    });

Route::post(
    '/artifacts/design-systems/check',
    CheckDesignSystemController::class,
)->name('artifacts.design_systems.check');
Route::post('/artifacts/design-systems', CreateDesignSystemController::class)->name('artifacts.design_systems.create');
