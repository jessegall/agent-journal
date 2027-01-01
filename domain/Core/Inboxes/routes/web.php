<?php

declare(strict_types=1);

use App\Http\Support\MachineRoute;
use App\Http\Support\SensitiveRoute;
use Domain\Core\Inboxes\Http\Controllers\FetchUploadController;
use Domain\Core\Inboxes\Http\Controllers\SendUploadController;
use Domain\Core\Inboxes\Support\UploadFetchLink;
use Domain\Core\Inboxes\Support\UploadSendLink;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Support\Facades\Route;

// An agent fetches a file here with its shell, which has no sign-in: the signature of the address is its only way in.
Route::get('/uploads/fetch/{upload}', FetchUploadController::class)
    ->withoutMiddleware(['auth', PreventRequestForgery::class, ...MachineRoute::BROWSER_MIDDLEWARE])
    ->middleware(['signed:relative', 'throttle:30,1,uploads', 'cache.headers:no_store'])
    ->defaults(SensitiveRoute::DEFAULT, true)
    ->name(UploadFetchLink::ROUTE);

// An agent sends a file of its folder here with its shell: the signature of the address is its only way in.
Route::post('/uploads/send/{inbox}/{actor}', SendUploadController::class)
    ->withoutMiddleware(['auth', PreventRequestForgery::class, ...MachineRoute::BROWSER_MIDDLEWARE])
    ->middleware(['signed:relative', 'throttle:30,1,uploads', 'cache.headers:no_store'])
    ->defaults(SensitiveRoute::DEFAULT, true)
    ->name(UploadSendLink::ROUTE);
