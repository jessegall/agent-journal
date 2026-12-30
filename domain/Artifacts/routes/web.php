<?php

declare(strict_types=1);

use App\Http\Middleware\InertiaMiddleware;
use App\Http\Middleware\LimitActionResponse;
use App\Http\Middleware\LoadChildPage;
use App\Http\Middleware\ResumeUnfinishedSetup;
use App\Http\Middleware\ServedRequestRecorder;
use App\Http\Support\SensitiveRoute;
use App\Http\Support\WalledRoute;
use Domain\Artifacts\Http\Controllers\CheckDesignSystemController;
use Domain\Artifacts\Http\Controllers\CreateDesignSystemController;
use Domain\Artifacts\Http\Controllers\DownloadArtifactController;
use Domain\Artifacts\Http\Controllers\EndLinkController;
use Domain\Artifacts\Http\Controllers\IssueLinkController;
use Domain\Artifacts\Http\Controllers\PrepareReleaseController;
use Domain\Artifacts\Http\Controllers\RelabelReleaseController;
use Domain\Artifacts\Http\Controllers\ShowReleaseFileController;
use Domain\Artifacts\Http\Controllers\ShowReleaseScreenController;
use Domain\Artifacts\Http\Controllers\ShowStillScreenController;
use Domain\Artifacts\Http\Controllers\TurnOnLinksController;
use Domain\Artifacts\Http\Middleware\AnswerOwnPageOnly;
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
    Route::get('/artifact-screens/releases/{release}/{position}', ShowReleaseScreenController::class)
        ->whereNumber('position')
        ->defaults(WalledRoute::DEFAULT, ScreenWall::class)
        ->defaults(SensitiveRoute::DEFAULT, true)
        ->name('artifacts.releases.screen');

    Route::get('/artifact-screens/{screen?}', ShowStillScreenController::class)
        ->where('screen', '.*')
        ->defaults(WalledRoute::DEFAULT, ScreenWall::class)
        ->defaults(SensitiveRoute::DEFAULT, true)
        ->name('artifacts.screens.show');
});

Route::get('/artifacts/{artifact}/versions/{version}/download', DownloadArtifactController::class)
    ->whereNumber('version')
    ->name('artifacts.download');

// Sharing by a link. End is not marked sensitive, so it waits through an update in place of being refused.
Route::middleware(AnswerOwnPageOnly::class)->withoutMiddleware(ServedRequestRecorder::class)->group(static function (): void {
    Route::post('/artifacts/{artifact}/releases', PrepareReleaseController::class)
        ->defaults(SensitiveRoute::DEFAULT, true)
        ->name('artifacts.releases.create');

    Route::post('/artifacts/{artifact}/releases/{release}/labels', RelabelReleaseController::class)
        ->defaults(SensitiveRoute::DEFAULT, true)
        ->name('artifacts.releases.labels');

    Route::get('/artifacts/{artifact}/releases/{release}/screens/{position}/file', ShowReleaseFileController::class)
        ->whereNumber('position')
        ->defaults(SensitiveRoute::DEFAULT, true)
        ->name('artifacts.releases.file');

    Route::post('/artifacts/{artifact}/links', IssueLinkController::class)
        ->defaults(SensitiveRoute::DEFAULT, true)
        ->name('artifacts.links.issue');

    Route::post('/artifacts/{artifact}/links/turn-on', TurnOnLinksController::class)
        ->defaults(SensitiveRoute::DEFAULT, true)
        ->name('artifacts.links.turn_on');

    Route::post('/artifacts/{artifact}/links/end', EndLinkController::class)->name('artifacts.links.end');
});

Route::post('/artifacts/design-systems/check', CheckDesignSystemController::class)->name('artifacts.design_systems.check');
Route::post('/artifacts/design-systems', CreateDesignSystemController::class)->name('artifacts.design_systems.create');
