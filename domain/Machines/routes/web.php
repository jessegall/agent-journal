<?php

declare(strict_types=1);

use App\Http\Support\MachineRoute;
use App\Http\Support\SensitiveRoute;
use Domain\Machines\Http\Controllers\ConnectMachineController;
use Domain\Machines\Http\Controllers\OfferMachineController;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Support\Facades\Route;

Route::post('/settings/machines/line', OfferMachineController::class)
    ->middleware(['auth', 'throttle:10,1,machines-line'])
    ->defaults(SensitiveRoute::DEFAULT, true)
    ->name('machines.offer');

Route::post('/machines/connect', ConnectMachineController::class)
    ->withoutMiddleware(['auth', PreventRequestForgery::class, ...MachineRoute::BROWSER_MIDDLEWARE])
    ->middleware(['throttle:10,1,machines-connect', 'cache.headers:no_store'])
    ->defaults(SensitiveRoute::DEFAULT, true)
    ->name('machines.connect');
