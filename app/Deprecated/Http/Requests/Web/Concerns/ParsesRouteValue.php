<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Requests\Web\Concerns;

use App\Deprecated\Http\Requests\Web\RouteValueReader;

/**
 * Reads a route parameter of the request's route, such as the record a page is about.
 *
 * @deprecated
 */
trait ParsesRouteValue
{
    protected function hasRouteValue(string $parameter): bool
    {
        return is_string($this->route($parameter));
    }

    protected function routeText(string $parameter): string
    {
        return RouteValueReader::textOf($this, $parameter);
    }
}
