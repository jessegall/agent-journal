<?php

declare(strict_types=1);

namespace App\Http\Requests\Web\Concerns;

use App\Http\Requests\Web\RouteValueReader;
use App\Http\RouteNumber;

/**
 * Reads a record number from a user route: a number no record can have is not found, and a route without the
 * parameter throws.
 *
 * @deprecated
 */
trait ParsesRouteNumber
{
    protected function routeNumber(string $parameter): int
    {
        $text = RouteValueReader::textOf($this, $parameter);

        return RouteNumber::of($text);
    }
}
