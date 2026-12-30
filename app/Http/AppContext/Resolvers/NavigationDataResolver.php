<?php

declare(strict_types=1);

namespace App\Http\AppContext\Resolvers;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Domains\NavigationEntry;
use App\Engine\Domains\NavigationGroup;
use App\Engine\Domains\NavigationItem;
use App\Engine\Domains\NavigationRows;
use App\Engine\DomainSwitches\Events\DomainSwitchEvent;
use App\Engine\Options\Option;
use App\Enums\Icon;
use App\Http\AppContext\JournalPages;
use App\Http\AppContext\NavigationData;
use App\Http\AppContext\NavigationGroupData;
use App\Http\AppContext\NavigationItemData;
use App\Http\AppContext\NavigationPlaceData;
use App\Http\AppContext\NavigationReader;
use App\Http\Pages\Contracts\PageResolver;
use App\Http\Pages\Contracts\SignalledResolver;
use App\Http\Support\PageVisibilityReader;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Http\Request;
use Illuminate\Routing\Router;
use Illuminate\Routing\UrlGenerator;
use Override;

/**
 * The side navigation: that of the domains, then the pages of the journal itself; and the entries the request's page
 * stands under.
 *
 * @implements PageResolver<NavigationData>
 */
#[Scoped]
final readonly class NavigationDataResolver implements PageResolver, SignalledResolver
{
    public function __construct(
        private NavigationReader $navigation,
        private Router $router,
        private UrlGenerator $urls,
        private Request $request,
        private JournalPages $pages,
        private PageVisibilityReader $visibility,
        private CurrentActor $current,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function reloadSignals(): array
    {
        return [DomainSwitchEvent::class, ...$this->visibility->reloadSignals()];
    }

    /**
     * The side navigation the viewer sees, the same on every page.
     */
    #[Override]
    public function resolve(): NavigationData
    {
        return $this->navigationOf();
    }

    /**
     * The keys of the entry the request's page stands under, with those of its parents.
     *
     * @return list<string>
     */
    public function currentKeys(): array
    {
        $path = '/'.trim($this->request->path(), '/');

        return $this->currentKeysIn($this->entries(), $path, [], [
            'length' => -1,
            'keys' => [],
        ])['keys'];
    }

    /**
     * The side navigation: its pages, its groups, and what stands in the sidebar.
     */
    private function navigationOf(): NavigationData
    {
        $items = [];
        $groups = [];
        $places = [];

        foreach ($this->entries() as $entry) {
            if ($entry instanceof NavigationGroup) {
                $groups[] = NavigationGroupData::from([
                    'key' => $entry->key,
                    'label' => $entry->label,
                    'icon' => $entry->icon,
                ]);
            }

            $group = $entry instanceof NavigationItem ? $entry->section->value : $entry->key();

            foreach ($entry->members() as $member) {
                $own = $this->itemsOf([$member], $group);

                array_push($items, ...$own);

                if ($this->standsInSidebar($member) && ($member instanceof NavigationRows || $own !== [])) {
                    $places[] = self::placeOf($member, $group);
                }
            }
        }

        return NavigationData::from([
            'items' => $items,
            'groups' => $groups,
            'places' => $places,
        ]);
    }

    /**
     * Whether the page or the rows stand among the others in the sidebar: not hidden, not at its bottom, and for a page
     * only while its route exists.
     */
    private function standsInSidebar(NavigationItem|NavigationRows $member): bool
    {
        if ($member instanceof NavigationRows || ! $member->isInSidebar) {
            return $member->isInSidebar;
        }

        return ! $member->isAtBottom && $this->router->has($member->routeName);
    }

    /**
     * The place of the page or the rows in the sidebar.
     */
    private static function placeOf(NavigationItem|NavigationRows $member, string $group): NavigationPlaceData
    {
        return NavigationPlaceData::from([
            'key' => $member->key(),
            'group' => $group,
            'holdsRows' => $member instanceof NavigationRows,
        ]);
    }

    /**
     * The entries of the navigation, worked out once for a request.
     *
     * @return list<NavigationEntry>
     */
    private function entries(): array
    {
        return once(fn (): array => $this->arrangedEntries());
    }

    /**
     * The entries of the domains, then the app's own pages, which no extension moves or hides.
     *
     * @return list<NavigationEntry>
     */
    private function arrangedEntries(): array
    {
        return [
            ...$this->navigation->read()->entries,
            new NavigationItem('help', __('core.http.help.title'), Icon::Help, isAtBottom: true, words: [
                __('core.http.help.words'),
            ]),
            ...$this->pages->all(),
        ];
    }

    /**
     * The sidebar's items of a domain's pages whose routes exist, in their group.
     *
     * @param  list<NavigationEntry>  $pages
     * @param  string  $group
     * @return list<NavigationItemData>
     */
    private function itemsOf(array $pages, string $group): array
    {
        $items = [];

        foreach ($pages as $page) {
            if ($this->isUnroutedPage($page) || $this->isOutOfMenu($page)) {
                continue;
            }

            $items[] = $this->itemOf($page, $group);
        }

        return $items;
    }

    /**
     * The sidebar's item of one page, with those below it.
     */
    private function itemOf(NavigationItem $page, string $group): NavigationItemData
    {
        $addresses = $this->addressesOf($page);
        $url = $addresses[0];
        $children = $this->itemsOf($page->children, $group);

        return NavigationItemData::from([
            'key' => $page->routeName,
            'label' => $page->label,
            'children' => $children,
            'isAtBottom' => $page->isAtBottom,
            'isInSidebar' => $page->isInSidebar,
            'icon' => $page->icon,
            'url' => $url,
            'entryUrl' => $page->entryRoute->map($this->addressOf(...))->getOrElse($url),
            'group' => $group,
            'addresses' => $addresses,
            'words' => $page->words,
        ]);
    }

    /**
     * The relative addresses that put the item in the current navigation path.
     *
     * @param  NavigationItem  $item
     * @return non-empty-list<string>
     */
    private function addressesOf(NavigationItem $item): array
    {
        return [$this->addressOf($item->routeName), ...array_map($this->addressOf(...), $item->tabRoutes)];
    }

    /**
     * The relative address of a named navigation route.
     */
    private function addressOf(string $routeName): string
    {
        return once(fn (): string => $this->urls->route($routeName, absolute: false));
    }

    /**
     * The best match so far after walking the items and their children: its address length and its keys.
     *
     * @param  list<NavigationEntry>  $entries
     * @param  string  $path
     * @param  list<string>  $parents
     * @param  array{length: int, keys: list<string>}  $best
     * @return array{length: int, keys: list<string>}
     */
    private function currentKeysIn(array $entries, string $path, array $parents, array $best): array
    {
        $longest = $best;

        foreach ($entries as $entry) {
            if ($entry instanceof NavigationGroup) {
                $longest = $this->currentKeysIn($entry->members, $path, $parents, $longest);

                continue;
            }

            if (! $entry instanceof NavigationItem || $this->isUnroutedPage($entry)) {
                continue;
            }

            $keys = [...$parents, $entry->routeName];

            foreach ($this->addressesOf($entry) as $written) {
                $address = rtrim($written, '/');

                if ($this->isUnder($path, $address) && strlen($address) >= $longest['length']) {
                    $longest = [
                        'length' => strlen($address),
                        'keys' => $keys,
                    ];
                }
            }

            $longest = $this->currentKeysIn($entry->children, $path, $keys, $longest);
        }

        return $longest;
    }

    /**
     * Whether the path is the address or lies below it; the root address matches only itself.
     *
     * @param  string  $path
     * @param  string  $address
     * @return bool
     */
    private function isUnder(string $path, string $address): bool
    {
        if (Option::fromValue($address)->isEmpty()) {
            return $path === '/';
        }

        return $path === $address || str_starts_with($path, $address.'/');
    }

    /**
     * Whether an extension keeps the page out of the menu of the viewer.
     */
    private function isOutOfMenu(NavigationItem $page): bool
    {
        return ! $this->visibility->showsInMenu($this->current->actor(), $this->addressOf($page->routeName));
    }

    /**
     * Whether the page is no navigation item or has no route.
     *
     * @param  mixed  $page
     *
     * @phpstan-assert-if-false =NavigationItem $page
     *
     * @return bool
     */
    private function isUnroutedPage(mixed $page): bool
    {
        return ! $page instanceof NavigationItem || ! $this->router->has($page->routeName);
    }
}
