<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Navigation\Contracts;

use Illuminate\Routing\Route;
use PhpOption\Option;

/**
 * The route a journal address opens, with its route values; an address no route serves opens none.
 *
 * @deprecated
 */
interface AddressRouteMatcher
{
    /**
     * @return Option<Route>
     */
    public function routeAt(string $address): Option;
}
