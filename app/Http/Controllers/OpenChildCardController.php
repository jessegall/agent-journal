<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Screens\Attributes\ChildPlace;
use App\Http\Screens\PageRouteReader;
use App\Http\Support\EndpointRequestReader;
use Illuminate\Container\Container;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Redirector;

/**
 * Opens the page of a floating card with that card open: what the card's own address leads to.
 */
final readonly class OpenChildCardController
{
    /**
     * The route value that names the class of the card.
     */
    public const string CARD = 'card';

    public function __construct(
        private Redirector $redirect,
        private PageRouteReader $routes,
        private EndpointRequestReader $requests,
        private Container $app,
    ) {}

    /**
     * Goes to the page the card belongs to, whose address names the card.
     */
    public function __invoke(Request $request): RedirectResponse
    {
        $route = $request->route();

        foreach ($this->requests->requestOf($route) as $own) {
            $this->app->make($own);
        }

        $card = $route->defaults[self::CARD];
        $parent = $this->routes->parentRouteOf($card);

        return $this->redirect->route($parent->name, [
            ...$route->originalParameters(),
            self::CARD => ChildPlace::of($card)->key,
        ]);
    }
}
