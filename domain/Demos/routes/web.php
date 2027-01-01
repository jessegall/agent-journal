<?php

declare(strict_types=1);

use App\Http\Middleware\ServedRequestRecorder;
use App\Http\Support\SensitiveRoute;
use Domain\Demos\Http\Controllers\AskDemoTicketController;
use Domain\Demos\Http\Controllers\CheckDemoDoorController;
use Domain\Demos\Http\Controllers\DeleteDemoController;
use Domain\Demos\Http\Controllers\OpenDemoDoorController;
use Domain\Demos\Http\Controllers\StartDemoController;
use Domain\Demos\Http\Controllers\StopDemoController;
use Domain\Demos\Http\Controllers\UseDemoDoorController;
use Domain\Demos\Http\Controllers\WakeDemoController;
use Illuminate\Support\Facades\Route;

// What the proxy of the demos asks: it takes no cookie or session, and the front door answers it on a port for the proxy
// alone (.docker/web/Caddyfile).
Route::withoutMiddleware(['web', 'auth', ServedRequestRecorder::class])->group(static function (): void {
    Route::post('/demo-door/open', OpenDemoDoorController::class)
        ->defaults(SensitiveRoute::DEFAULT, true)
        ->name('demos.door.open');

    Route::post('/demo-door/check', CheckDemoDoorController::class)
        ->defaults(SensitiveRoute::DEFAULT, true)
        ->name('demos.door.check');

    Route::post('/demo-door/used', UseDemoDoorController::class)->name('demos.door.used');
});

Route::post('/demos/{slug}/wake', WakeDemoController::class)->name('demos.wake');
Route::post('/demos/{slug}/start', StartDemoController::class)->name('demos.start');
Route::post('/demos/{slug}/ticket', AskDemoTicketController::class)
    ->defaults(SensitiveRoute::DEFAULT, true)
    ->name('demos.ticket');
Route::post('/demos/{slug}/stop', StopDemoController::class)->name('demos.stop');
Route::delete('/demos/{slug}', DeleteDemoController::class)->name('demos.delete');
