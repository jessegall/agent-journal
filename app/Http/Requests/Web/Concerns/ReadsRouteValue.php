<?php

declare(strict_types=1);

namespace App\Http\Requests\Web\Concerns;

use App\Http\Requests\Web\RouteValues;

/**
 * Reads a route parameter of the request's route, such as the record a page is about.
 */
trait ReadsRouteValue
{
    protected function hasRouteValue(string $parameter): bool
    {
        return is_string($this->route($parameter));
    }

    protected function routeText(string $parameter): string
    {
        return RouteValues::textOf($this, $parameter);
    }
}
