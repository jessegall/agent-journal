<?php

declare(strict_types=1);

namespace App\Http\Navigation\Declarations;

/**
 * An item's route by its name, with the query values its address takes, before the server makes the address and
 * method from the registered route.
 */
final readonly class NamedMenuRoute
{
    /**
     * @param  array<string, string>  $query
     */
    public function __construct(public string $name, public array $query = []) {}
}
