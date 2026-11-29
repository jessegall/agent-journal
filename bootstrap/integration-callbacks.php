<?php

declare(strict_types=1);

use App\Http\Middleware\Connections\GuardCallbackRequest;
use App\Http\Middleware\Connections\SecureCallbackResponse;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Routing\RouteCollection;
use Illuminate\Routing\Router;

/*
 * The integration callback application: the same Core and domains, but after every provider has booted its routes are
 * replaced by the callback routes alone, on the configured callback host only, with no session, sign-in, Inertia or
 * CSRF; every other host, path and method, and every failure, is answered with a plain refusal.
 */
return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(using: function (Application $app, Router $router): void {
        $app->booted(function () use ($router): void {
            $router->setRoutes(new RouteCollection());
            $router->group([], dirname(__DIR__).'/routes/connections/integration-callbacks.php');
        });
    })
    ->withEvents(discover: false)
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->use([GuardCallbackRequest::class, SecureCallbackResponse::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->respond(fn () => SecureCallbackResponse::notFound());
    })->create();
