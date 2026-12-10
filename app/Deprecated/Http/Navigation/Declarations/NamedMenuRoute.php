<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Navigation\Declarations;

/**
 * An item's route by its name, with the query values its address takes, before the server makes the address and
 * method from the registered route.
 *
 * @deprecated
 */
final readonly class NamedMenuRoute
{
    /**
     * @param  array<string, string>  $query
     * @param  array<string, string>  $routeValues  the values the route takes beside the menu's record
     */
    public function __construct(public string $name, public array $query = [], public array $routeValues = []) {}
}
