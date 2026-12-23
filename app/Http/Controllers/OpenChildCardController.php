<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Screens\Attributes\ChildPlace;
use App\Http\Screens\PageRouteReader;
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

    public function __construct(private Redirector $redirect, private PageRouteReader $routes) {}

    /**
     * Goes to the page the card belongs to, whose address names the card.
     */
    public function __invoke(Request $request): RedirectResponse
    {
        $card = $request->route()->defaults[self::CARD];
        $parent = $this->routes->parentRouteOf($card);

        return $this->redirect->route($parent->name, [
            ...$request->route()->originalParameters(),
            self::CARD => ChildPlace::of($card)->key,
        ]);
    }
}
