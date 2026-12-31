<?php

declare(strict_types=1);

namespace App\Http\Screens\Dto;

use App\Engine\Attributes\RawData;
use App\Engine\Data\JournalDto;
use App\Http\Controllers\RenderPageController;
use App\Http\Pages\PageObject;
use Illuminate\Http\Request;

/**
 * The page an address opens, with the values its route names and its query.
 */
final class PageAddress extends JournalDto
{
    /**
     * @param  class-string<PageObject>  $page
     * @param  array<string, string>  $routeValues
     * @param  array<string, mixed>  $query
     */
    public function __construct(
        public readonly string $page,
        public readonly array $routeValues = [],
        #[RawData('the query of the address as the browser sent it')]
        public readonly array $query = [],
    ) {}

    /**
     * The page the request's route renders.
     */
    public static function ofRequest(Request $request): self
    {
        $route = $request->route();
        $names = array_flip($route->parameterNames());
        $routeValues = array_intersect_key($route->originalParameters(), $names);

        return new self($route->defaults[RenderPageController::PAGE], $routeValues, $request->query());
    }

    /**
     * Whether both are the same address of the same page.
     */
    public function equals(self $other): bool
    {
        return $this->page === $other->page
            && $this->query === $other->query
            && $this->routeValues === $other->routeValues;
    }

    /**
     * Whether both addresses have the same query and the same value for each of the route values named.
     *
     * @param  self  $other
     * @param  list<string>  $routeValues
     * @return bool
     */
    public function agreesWith(self $other, array $routeValues): bool
    {
        return $this->query === $other->query && $this->hasSameValues($other, $routeValues);
    }

    /**
     * Whether both addresses have the same value for each of the route values named.
     *
     * @param  self  $other
     * @param  list<string>  $routeValues
     * @return bool
     */
    public function hasSameValues(self $other, array $routeValues): bool
    {
        $names = array_flip($routeValues);
        $values = array_intersect_key($this->routeValues, $names);

        return count($values) === count($names)
            && $values === array_intersect_key($other->routeValues, $names);
    }
}
