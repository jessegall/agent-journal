<?php

declare(strict_types=1);

namespace App\Http\Requests\Web\Concerns;

/**
 * Reads a route parameter that only some of a page's addresses carry, such as the record read beside a list.
 */
trait ReadsRouteValue
{
    protected function hasRouteValue(string $parameter): bool
    {
        return is_string($this->route($parameter));
    }

    protected function routeText(string $parameter): string
    {
        return (string) $this->route($parameter);
    }
}
