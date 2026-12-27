<?php

declare(strict_types=1);

namespace App\Http\Screens;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Reflection\Reflector;
use App\Http\Actions\PageActionAccess;
use App\Http\Screens\Attributes\ChildAddress;
use App\Http\Screens\Attributes\ChildPlace;
use App\Http\Screens\Attributes\ChildScreen;
use App\Http\Screens\Attributes\SharedTab;
use App\Http\Screens\Data\ChildScreenTabData;
use App\Http\Screens\Data\PagePanelData;
use App\Http\Screens\Exceptions\ChildScreenRefused;
use Illuminate\Container\Attributes\Scoped;
use Override;

/**
 * The child pages the domains that run list, by the page they extend.
 */
#[Scoped]
final readonly class ChildScreenRegistry implements Contracts\ChildScreenRegistry
{
    /**
     * The child pages by the page they extend.
     */
    private ChildrenByParent $children;

    /**
     * @param  Journal  $journal
     * @param  PageActionAccess  $access
     * @param  CurrentActor  $current
     *
     * @throws ChildScreenRefused
     */
    public function __construct(
        Journal $journal,
        private PageActionAccess $access,
        private CurrentActor $current,
    ) {
        $this->children = ChildrenByParent::withAttribute($journal, ChildScreen::class);
    }

    /**
     * {@inheritDoc}
     *
     * @template TParent of object
     *
     * @param  class-string<TParent>  $parent
     * @return list<class-string<TParent>>
     */
    #[Override]
    public function childrenOf(string $parent): array
    {
        return $this->children->of($parent);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function tabsOf(string $parent, array $parameters): array
    {
        $tabs = array_filter(
            $this->childrenOf($parent),
            static fn (string $page): bool => Reflector::of($page)->attribute(ChildScreen::class)->isTab,
        );

        $viewer = $this->current->actor();
        $allowed = array_filter($tabs, $this->access->allowsClass(?, $parameters, $viewer));

        return array_values(array_map(ChildScreenTabData::ofPage(?, $parameters), $allowed));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function panelOf(
        string $parent,
        string $key,
        string $label,
        array $parameters,
        string $pageRoute,
        Option $openPage = new None(),
        array $openParameters = [],
    ): PagePanelData {
        $tabs = $this->tabsOf($parent, $parameters);
        $closeHref = route($pageRoute, $parameters);

        $panel = PagePanelData::ofChildScreens($key, $label, $tabs, $openPage, $closeHref);

        foreach ($openPage->filter(self::isUnderSharedTab(...)) as $page) {
            $listHref = route(ChildPlace::of($page)->route, $parameters);

            $address = Reflector::of($page)->attribute(ChildAddress::class);
            $recordHref = route($address->name, [...$parameters, ...$openParameters]);

            return $panel->withRecord($recordHref, $listHref);
        }

        return $panel;
    }

    /**
     * Whether the page opens under the tab of a sibling, as a record does under the tab of its list.
     *
     * @param  class-string  $page
     * @return bool
     */
    private static function isUnderSharedTab(string $page): bool
    {
        return Reflector::of($page)->hasAttribute(SharedTab::class);
    }
}
