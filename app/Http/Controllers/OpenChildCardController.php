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

    /**
     * The header in which the journal's own pages name the card, so their address stays that of the page.
     */
    public const string CARD_HEADER = 'X-Journal-Card';

    public function __construct(
        private Redirector $redirect,
        private PageRouteReader $routes,
        private EndpointRequestReader $requests,
        private Container $app,
    ) {}

    /**
     * Goes to the page the card belongs to. Its address names the card only for a browser that opens it from elsewhere,
     * as a visit of the journal's own page names it in a header, which goes along.
     */
    public function __invoke(Request $request): RedirectResponse
    {
        $route = $request->route();

        foreach ($this->requests->requestOf($route) as $own) {
            $this->app->make($own);
        }

        $card = $route->defaults[self::CARD];
        $parent = $this->routes->parentRouteOf($card);

        if ($request->hasHeader(self::CARD_HEADER)) {
            $named = [];
        } else {
            $named = [self::CARD => ChildPlace::of($card)->key];
        }

        // The route's own value names the class of the card, which is nothing for an address.
        $parameters = array_diff_key($route->originalParameters(), [self::CARD => $card]);

        return $this->redirect->route($parent->name, [...$parameters, ...$named]);
    }
}
