<?php

declare(strict_types=1);

use App\Http\Support\MachineRoute;
use App\Http\Support\SensitiveRoute;
use Domain\Machines\Http\Controllers\ConnectMachineController;
use Domain\Machines\Http\Controllers\OfferMachineController;
use Domain\Machines\Http\Controllers\RecordServiceReportController;
use Domain\Machines\Http\Controllers\ShowMachineProgramController;
use Domain\Machines\Http\Controllers\ShowServiceStateController;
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

// The program a line for Runs processes fetches, with no session: it holds no code and no secret.
Route::get('/install/m/{number}/{system}', ShowMachineProgramController::class)
    ->withoutMiddleware(['auth', PreventRequestForgery::class, ...MachineRoute::BROWSER_MIDDLEWARE])
    ->middleware(['throttle:30,1,machines-program', 'cache.headers:no_store'])
    ->defaults(SensitiveRoute::DEFAULT, true)
    ->name('machines.program');

// What the connection service asks, over a port of the front door for it alone; the request itself checks its secret.
Route::get('/machines/service/state', ShowServiceStateController::class)
    ->withoutMiddleware(['auth', PreventRequestForgery::class, ...MachineRoute::BROWSER_MIDDLEWARE])
    ->middleware('cache.headers:no_store')
    ->defaults(SensitiveRoute::DEFAULT, true)
    ->name('machines.service.state');

Route::post('/machines/service/reports', RecordServiceReportController::class)
    ->withoutMiddleware(['auth', PreventRequestForgery::class, ...MachineRoute::BROWSER_MIDDLEWARE])
    ->middleware('cache.headers:no_store')
    ->defaults(SensitiveRoute::DEFAULT, true)
    ->name('machines.service.reports');
