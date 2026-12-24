<?php

declare(strict_types=1);

namespace App\Http\Support;

use App\Engine\Options\Option;
use App\Http\Controllers\OpenChildCardController;
use App\Http\Controllers\RenderPageController;
use Illuminate\Routing\Route;

/**
 * The class a route opens.
 */
final readonly class RouteClass
{
    /**
     * The page, the floating card or the controller of the route; none for one that runs no class.
     *
     * @param  Route  $route
     * @return Option<class-string>
     */
    public static function of(Route $route): Option
    {
        $opened = $route->defaults[RenderPageController::PAGE]
            ?? $route->defaults[OpenChildCardController::CARD]
            ?? null;

        return Option::fromValue($opened ?? $route->getControllerClass());
    }
}
