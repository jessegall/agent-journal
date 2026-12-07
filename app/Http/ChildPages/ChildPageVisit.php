<?php

declare(strict_types=1);

namespace App\Http\ChildPages;

use App\Http\Navigation\Contracts\AddressRouteMatcher;
use App\Http\Pages\ChildPages\Contracts\ChildPage;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * A partial visit between pages of the same record reads the destination's properties less the lazy ones already loaded.
 */
final readonly class ChildPageVisit
{
    /**
     * What the browser's child page visit asks for beside any props it names, followed by a colon and the address it
     * shows; only the server can fill it in.
     */
    public const string PROPERTIES_PLACEHOLDER = '__child_page';

    public function __construct(
        private AddressRouteMatcher $addresses,
        private ChildPageRegistry $childPages,
        private ChildPagePropertyReader $properties,
    ) {}

    /**
     * Fills the placeholder with the properties needed on the destination route.
     */
    public function restrictTo(Request $request, string $route): void
    {
        $requested = PartialReloadHeader::of($request);

        if (! $requested->holdsPlaceholder()) {
            return;
        }

        if (! $this->childPages->hasRoute($route)) {
            $requested->keepNamedProps();

            return;
        }

        $this->restrictChildProps($request, $route, $requested);
    }

    /**
     * The child page at the address shown, when it is a page of the same record as the destination.
     *
     * @return Option<class-string<ChildPage>>
     */
    private function shownPageOf(Request $request, string $address): Option
    {
        $shownRoute = $this->addresses->routeAt($address);

        if ($this->hasDifferentShownRecord($shownRoute, $request)) {
            return None::create();
        }

        return $this->childPages->pageRoutedAs((string) $shownRoute->get()->getName());
    }

    /**
     * @param  Option<class-string<ChildPage>>  $shownPage
     * @return Option<list<string>>
     */
    private function propertiesFor(string $route, Option $shownPage): Option
    {
        if ($shownPage->isEmpty()) {
            return None::create();
        }

        $shown = $shownPage->get();
        $destination = $this->destinationProperties($route, $shown);

        return $destination->map(fn (array $props) => $this->withoutLoaded($props, $shown));
    }

    /**
     * @param  class-string<ChildPage>  $shown
     * @return Option<list<string>>
     */
    private function destinationProperties(string $route, string $shown): Option
    {
        $child = $this->childPages->pageRoutedAs($route);

        if ($child->isDefined()) {
            return new Some($this->properties->sentBy($child->get()));
        }

        $parent = $this->childPages->parentRoutedAs($route, $shown);

        return $parent->map($this->properties->sentByParent(...));
    }

    /**
     * @param  list<string>  $properties
     * @param  class-string<ChildPage>  $shown
     * @return list<string>
     */
    private function withoutLoaded(array $properties, string $shown): array
    {
        $loaded = $this->properties->loadedBy($shown);
        $missing = array_diff($properties, $loaded);

        return array_values($missing);
    }

    /**
     * Whether every route value of the destination is the same in the shown route, such as agent 7 on both its
     * Sessions tab and its terminal; a visit from the list alone or to another record is not.
     */
    private function showsSameRecord(Request $request, Route $shownRoute): bool
    {
        $destination = $request->route();

        if (! $this->isRoute($destination)) {
            return false;
        }

        $values = $destination->originalParameters();

        return array_intersect_assoc($values, $shownRoute->originalParameters()) === $values;
    }

    private function restrictChildProps(Request $request, string $route, PartialReloadHeader $requested): void
    {
        $shownPage = $this->shownPageOf($request, $requested->shownAddress());
        $properties = $this->propertiesFor($route, $shownPage);

        if ($properties->isEmpty()) {
            $requested->keepNamedProps();

            return;
        }

        $requested->fillPlaceholderWith($properties->get());
    }

    /** @phpstan-assert-if-true Route $destination */
    private function isRoute(mixed $destination): bool
    {
        return $destination instanceof Route;
    }

    /** @param  \PhpOption\Option<*>  $shownRoute */
    private function hasDifferentShownRecord(\PhpOption\Option $shownRoute, \Illuminate\Http\Request $request): bool
    {
        return $shownRoute->isEmpty() || ! $this->showsSameRecord($request, $shownRoute->get());
    }
}
