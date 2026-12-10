<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Requests\Web\Exceptions;

use LogicException;

/**
 * A request read a route value its route does not have: the request is used on a route it was not written for.
 *
 * @deprecated
 */
final class RouteValueMissing extends LogicException
{
    public function __construct(public readonly string $parameter, public readonly string $routeName)
    {
        parent::__construct(sprintf('The route %s has no %s value to read.', $routeName, $parameter));
    }
}
