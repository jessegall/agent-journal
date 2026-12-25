<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Http\Screens\PageAboveReader;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Routing\Redirector;
use Illuminate\Routing\Router;
use Symfony\Component\HttpFoundation\Response;

/**
 * Goes to the page itself when the record that stands beside it is gone, such as one deleted while it was open. A page
 * that is open and reads a part of itself again gets the address in place of the page.
 */
final readonly class CloseMissingPanel
{
    public function __construct(private Router $router, private Redirector $redirect) {}

    /**
     * Gives the page of the parent's route in place of a record that is not found, or its address.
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

        $redirect = $this->redirect->route($parentRoute, $parameters);

        if (PageAboveReader::isPartialRead($request)) {
            $response->headers->set(PageAboveReader::HEADER, $redirect->getTargetUrl());

            return $response;
        }

        return $redirect;
    }
}
