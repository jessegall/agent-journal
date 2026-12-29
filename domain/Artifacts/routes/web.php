<?php

declare(strict_types=1);

use App\Http\Middleware\InertiaMiddleware;
use App\Http\Middleware\LimitActionResponse;
use App\Http\Middleware\LoadChildPage;
use App\Http\Middleware\ResumeUnfinishedSetup;
use App\Http\Support\SensitiveRoute;
use App\Http\Support\WalledRoute;
use Domain\Artifacts\Http\Controllers\CheckDesignSystemController;
use Domain\Artifacts\Http\Controllers\CreateDesignSystemController;
use Domain\Artifacts\Http\Controllers\DownloadArtifactController;
use Domain\Artifacts\Http\Controllers\ShowStillScreenController;
use Domain\Artifacts\Http\ScreenWall;
use Illuminate\Support\Facades\Route;

// A frame shows this address: it asks who looks itself and never leads on, not to signing in either. Every path under
// it passes the wall, which the pattern of the screen makes sure of.
Route::get('/artifact-screens/{screen?}', ShowStillScreenController::class)
    ->where('screen', '.*')
    ->withoutMiddleware([
        'auth',
        ResumeUnfinishedSetup::class,
        InertiaMiddleware::class,
        LoadChildPage::class,
        LimitActionResponse::class,
    ])
    ->defaults(WalledRoute::DEFAULT, ScreenWall::class)
    ->defaults(SensitiveRoute::DEFAULT, true)
    ->name('artifacts.screens.show');

Route::get('/artifacts/{artifact}/versions/{version}/download', DownloadArtifactController::class)
    ->whereNumber('version')
    ->name('artifacts.download');

Route::post('/artifacts/design-systems/check', CheckDesignSystemController::class)->name('artifacts.design_systems.check');
Route::post('/artifacts/design-systems', CreateDesignSystemController::class)->name('artifacts.design_systems.create');
