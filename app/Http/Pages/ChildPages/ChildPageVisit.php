<?php

declare(strict_types=1);

namespace App\Http\Pages\ChildPages;

use App\Http\Navigation\Contracts\AddressRoutes;
use App\Http\Pages\ChildPages\Contracts\ChildPage;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use PhpOption\None;
use PhpOption\Option;

/**
 * A partial visit whose placeholder names the address shown, such as __child_page:/agents/7/sessions: to a child page of
 * the record shown, such as another tab of the same agent, only the child page's properties are read, less the lazy
 * ones the shown page has loaded already; any other visit is sent whole.
 */
final readonly class ChildPageVisit
{
    /**
     * What the browser's child page visit asks for beside any props it names, followed by a colon and the address it
     * shows; only the server can fill it in.
     */
    public const string PROPERTIES_PLACEHOLDER = '__child_page';

    public function __construct(
        private AddressRoutes $addresses,
        private ChildPageRegistry $childPages,
        private ChildPageProperties $properties,
    ) {}

    /**
     * Fills the placeholder with the child page's properties when the address shown is a page of the same record,
     * leaving out the lazy ones it has loaded; any other visit gets only the names it gave itself, or the whole page.
     *
     * @param  class-string<ChildPage>  $page
     */
    public function restrictTo(Request $request, string $page): void
    {
        $requested = RequestedProps::of($request);

        if (! $requested->holdsPlaceholder()) {
            return;
        }

        $shownPage = $this->shownPageOf($request, $requested->shownAddress());
        $childProperties = $this->childPropertiesFor($page, $shownPage);
        $requested->fillPlaceholderWith($childProperties);
    }

    /**
     * Takes the placeholder out of a visit to a page that is no child page: it keeps only the props it named, or gets
     * the whole page.
     */
    public function dropPlaceholder(Request $request): void
    {
        $requested = RequestedProps::of($request);

        if (! $requested->holdsPlaceholder()) {
            return;
        }

        $requested->fillPlaceholderWith([]);
    }

    /**
     * The child page at the address shown, when it is a page of the same record as the destination.
     *
     * @return Option<class-string<ChildPage>>
     */
    private function shownPageOf(Request $request, string $address): Option
    {
        $shownRoute = $this->addresses->routeAt($address);

        if ($shownRoute->isEmpty() || ! $this->showsSameRecord($request, $shownRoute->get())) {
            return None::create();
        }

        return $this->childPages->pageRoutedAs((string) $shownRoute->get()->getName());
    }

    /**
     * The child page's properties less the lazy ones the shown page has loaded; none when no page of the record is
     * shown.
     *
     * @param  class-string<ChildPage>  $page
     * @param  Option<class-string<ChildPage>>  $shownPage
     * @return list<string>
     */
    private function childPropertiesFor(string $page, Option $shownPage): array
    {
        if ($shownPage->isEmpty()) {
            return [];
        }

        $loaded = $this->properties->loadedBy($shownPage->get());

        return array_values(array_diff($this->properties->sentBy($page), $loaded));
    }

    /**
     * Whether every route value of the destination is the same in the shown route, such as agent 7 on both its
     * Sessions tab and its terminal; a visit from the list alone or to another record is not.
     */
    private function showsSameRecord(Request $request, Route $shownRoute): bool
    {
        $destination = $request->route();

        if (! $destination instanceof Route) {
            return false;
        }

        $values = $destination->originalParameters();

        return array_intersect_assoc($values, $shownRoute->originalParameters()) === $values;
    }
}
