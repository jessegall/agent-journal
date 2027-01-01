<?php

declare(strict_types=1);

namespace App\Http\Screens;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Controllers\RenderPageController;
use App\Http\Screens\Dto\PageAddress;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Routing\Router;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

/**
 * Reads which page an address of the journal opens.
 */
#[Scoped]
final readonly class PageAddressReader
{
    public function __construct(private Router $router) {}

    /**
     * The page the address opens, with its route values and its query; none for an address that opens no page.
     *
     * @param  string  $address  from the root of the site, such as /settings/request-log?page=2
     * @return Option<PageAddress>
     */
    public function pageAt(string $address): Option
    {
        if (! str_starts_with($address, '/')) {
            return new None();
        }

        $request = Request::create($address);

        foreach ($this->routeOf($request) as $route) {
            $request->setRouteResolver(static fn (): Route => $route);

            return new Some(PageAddress::ofRequest($request));
        }

        return new None();
    }

    /**
     * The route of the page the request opens; none for a request that opens no page.
     *
     * @param  Request  $request
     * @return Option<Route>
     */
    private function routeOf(Request $request): Option
    {
        try {
            $matched = $this->router->getRoutes()->match($request);
        } catch (HttpExceptionInterface) {
            return new None();
        }

        $route = $this->copyOf($matched);

        return Option::when(isset($route->defaults[RenderPageController::PAGE]), $route);
    }

    /**
     * The route with the values of the address it was matched to. The router hands out one route for every address it
     * fits, so the route of the request in hand gets its own values back.
     */
    private function copyOf(Route $matched): Route
    {
        $copy = clone $matched;

        foreach (Option::fromValue($this->router->current()) as $current) {
            $current->bind($this->router->getCurrentRequest());
        }

        return $copy;
    }
}
