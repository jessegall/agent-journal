<?php

declare(strict_types=1);

use App\Http\Middleware\OwnerGuard;
use App\Http\Middleware\RequirePassword;
use Illuminate\Support\Facades\Route;
use Tests\Fixtures\ConfirmedActions\ClearByInterfaceController;
use Tests\Fixtures\ConfirmedActions\ClearByMarkController;
use Tests\Fixtures\ConfirmedActions\ClearByMiddlewareController;

// The middleware stands before the check of the owner here, and still asks last.
Route::post('/shelf/by-middleware', ClearByMiddlewareController::class)->middleware([
    RequirePassword::named('core.frontend.words.cancel'),
    OwnerGuard::class,
]);
Route::get('/shelf/by-middleware', ClearByMiddlewareController::class)->middleware(RequirePassword::named('core.frontend.words.cancel'));
Route::post('/shelf/unnamed', ClearByMiddlewareController::class)->middleware(RequirePassword::class);
Route::post('/shelf/by-mark', ClearByMarkController::class)->middleware(OwnerGuard::class);
Route::post('/shelf/by-interface', ClearByInterfaceController::class)->middleware(OwnerGuard::class);
