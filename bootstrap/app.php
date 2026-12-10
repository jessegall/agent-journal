<?php

declare(strict_types=1);

use App\Http\Controllers\Hooks\HookController;
use App\Http\Middleware\ActAsSignedInUser;
use App\Http\Middleware\HandleInertiaRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

/*
 * The app as the engine runs it: each domain listed in bootstrap/engine-domains.php brings its own routes, listeners and
 * migrations through the engine's service provider.
 */
return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withEvents(discover: false)
    ->withMiddleware(function (Middleware $middleware): void {
        // The app listens on 127.0.0.1 only, so whatever forwards to it is the server's own HTTPS proxy.
        $middleware->trustProxies(at: '*');
        $middleware->web(append: [ActAsSignedInUser::class, HandleInertiaRequests::class]);
        $middleware->trimStrings(except: [HookController::isHookCall(...)]);
        $middleware->convertEmptyStringsToNull(except: [HookController::isHookCall(...)]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {})
    ->create();
