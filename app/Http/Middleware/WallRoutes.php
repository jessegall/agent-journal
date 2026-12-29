<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Http\Support\WalledRoute;
use Closure;
use Illuminate\Contracts\Container\Container;
use Illuminate\Http\Request;
use Illuminate\Routing\Router;
use Symfony\Component\HttpFoundation\Response;

/**
 * Passes every answer of a walled address through its wall, last of all.
 */
final readonly class WallRoutes
{
    public function __construct(private Router $router, private Container $app) {}

    /**
     * Gives the answer of the wall in place of the one made, for a walled address.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        foreach (WalledRoute::wallOf($request, $this->router) as $wall) {
            return $this->app->make($wall)->answer($request, $response);
        }

        return $response;
    }
}
