<?php

declare(strict_types=1);

namespace Domain\Chat\Support\Docking;

use App\Deprecated\Http\Navigation\Contracts\AddressRouteMatcher;
use App\Deprecated\Http\Navigation\Contracts\DeclaredPageCatalogue;
use Domain\Chat\Support\Cards\DestinationArgument;
use Domain\Chat\Support\Cards\DockDestination;
use Illuminate\Routing\Route;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * Turns an address a record card names into the declared page it serves, with its route arguments; an address that
 * serves no declared page, or none at all, opens nothing.
 *
 * @deprecated
 */
final readonly class DeclaredPageRouteMatcher
{
    public function __construct(private AddressRouteMatcher $addresses, private DeclaredPageCatalogue $declarations) {}

    /**
     * @return Option<DockDestination>
     */
    public function destinationOf(string|null $address = null): Option
    {
        if ($address === null) {
            return None::create();
        }

        $matched = $this->addresses->routeAt($address);

        if ($matched->isEmpty()) {
            return None::create();
        }

        $route = $matched->get();

        return $this->declaredDestination($route);
    }

    /** @return Option<DockDestination> */
    private function declaredDestination(Route $route): Option
    {
        $arguments = array_map(
            fn (string $name) => new DestinationArgument($name, (string) $route->originalParameter($name)),
            $route->parameterNames(),
        );

        $name = $route->getName();

        if ($this->hasNoDeclaredDestination($name)) {
            return None::create();
        }

        return new Some(new DockDestination($name, ...$arguments));
    }

    /** @phpstan-assert-if-false !=null $name */
    private function hasNoDeclaredDestination(string|null $name = null): bool
    {
        return $name === null || ! $this->declarations->declares($name);
    }
}
