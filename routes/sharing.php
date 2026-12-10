<?php

declare(strict_types=1);

use App\Deprecated\Http\Controllers\Sharing\ProbeChallengeController;
use App\Deprecated\Http\Controllers\Sharing\ReadShareController;
use App\Deprecated\Http\Controllers\Sharing\SharingAssetController;
use App\Deprecated\Http\Middleware\Sharing\ClearReadPermit;
use Illuminate\Support\Facades\Route;

Route::match(['GET', 'HEAD'], '/s/{token}/{path?}', ReadShareController::class)
    ->middleware(ClearReadPermit::class)
    ->where('token', '[A-Za-z0-9_-]{43}')
    ->where('path', '.*');

Route::match(['GET', 'HEAD'], '/build-sharing/{file}', SharingAssetController::class)
    ->where('file', '[A-Za-z0-9._/-]+');

Route::get('/_probe/{challenge}', ProbeChallengeController::class)
    ->where('challenge', '[a-f0-9]{32}');
