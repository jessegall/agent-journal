<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Routing\Redirector;
use Illuminate\Routing\Router;
use Symfony\Component\HttpFoundation\Response;

/**
 * Goes to the page itself when the record that stands beside it is gone, such as one deleted while it was open.
 */
final readonly class CloseMissingPanel
{
    public function __construct(private Router $router, private Redirector $redirect) {}

    /**
     * Gives the page of the parent's route in place of a record that is not found.
     *
     * @param  Request  $request
     * @param  Closure(Request): Response  $next
     * @param  string  $parentRoute
     * @return Response
     */
    public function handle(Request $request, Closure $next, string $parentRoute): Response
    {
        $response = $next($request);
        $parent = $this->router->getRoutes()->getByName($parentRoute);

        if (! $response->isNotFound() || $parent === null) {
            return $response;
        }

        $parameters = array_intersect_key($request->route()->parameters(), array_flip($parent->parameterNames()));

        return $this->redirect->route($parentRoute, $parameters);
    }
}
