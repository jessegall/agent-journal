<?php

declare(strict_types=1);

namespace App\Http\AppContext\Resolvers;

use App\Engine\Domains\DomainRegistry;
use App\Engine\Domains\NavigationEntry;
use App\Engine\Domains\NavigationGroup;
use App\Engine\Domains\NavigationItem;
use App\Engine\Options\Option;
use App\Enums\Icon;
use App\Http\AppContext\NavigationData;
use App\Http\AppContext\NavigationGroupData;
use App\Http\AppContext\NavigationItemData;
use App\Http\Pages\Contracts\PageResolver;
use App\Http\Support\OwnerCheck;
use Illuminate\Http\Request;
use Illuminate\Routing\Router;
use Illuminate\Routing\UrlGenerator;
use Override;

/**
 * The side navigation: the pages each enabled domain declares, then the app's own; and the entries the request's page
 * stands under.
 *
 * @implements PageResolver<NavigationData>
 */
final readonly class NavigationDataResolver implements PageResolver
{
    private const string GROUP = 'journal';

    public function __construct(
        private DomainRegistry $domains,
        private Router $router,
        private UrlGenerator $urls,
        private Request $request,
        private OwnerCheck $owner,
    ) {}

    /**
     * The side navigation, the same on every page.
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
        return $this->currentKeysOf($this->navigationOf()->items, $this->request);
    }

    /**
     * The side navigation: what each registered domain puts in it, then the app's own pages.
     */
    private function navigationOf(): NavigationData
    {
        $entries = [];

        foreach ($this->domains->domains() as $domain) {
            $entries = [...$entries, ...$domain->navigation()->entries];
        }

        usort($entries, self::compareEntries(...));

        $appPages = [
            new NavigationItem('help', __('core.http.help.title'), Icon::Help, isAtBottom: true),
            new NavigationItem(
                'settings',
                __('core.app_context.navigation.navigation_of.label.settings'),
                Icon::Settings,
                isInSidebar: false,
            ),
        ];

        if ($this->owner->passes()) {
            array_unshift($appPages, new NavigationItem(
                'users.index',
                __('core.app_context.navigation.navigation_of.label.users'),
                Icon::User,
                isInSidebar: false,
            ));
        }

        $items = [];

        $groups = [NavigationGroupData::from([
            'key' => self::GROUP,
            'label' => __('core.app_context.navigation.navigation_of.label.journal'),
        ])];

        foreach ([...$entries, ...$appPages] as $entry) {
            if ($entry instanceof NavigationGroup) {
                $groups[] = NavigationGroupData::from([
                    'key' => $entry->key,
                    'label' => $entry->label,
                ]);

                $items = [...$items, ...$this->itemsOf($entry->items, $entry->key)];

                continue;
            }

            $section = $entry instanceof NavigationItem ? $entry->section->value : self::GROUP;

            $items = [...$items, ...$this->itemsOf([$entry], $section)];
        }

        return NavigationData::from([
            'items' => $items,
            'groups' => $groups,
        ]);
    }

    /**
     * The order of two entries of the navigation: by their section, then by their place in it; a group goes last.
     */
    private static function compareEntries(NavigationEntry $first, NavigationEntry $second): int
    {
        return self::positionOf($first) <=> self::positionOf($second);
    }

    /**
     * Where an entry stands: its section's order, then its place within the section.
     *
     * @param  NavigationEntry  $entry
     * @return array{0: int, 1: int}
     */
    private static function positionOf(NavigationEntry $entry): array
    {
        if ($entry instanceof NavigationItem) {
            return [$entry->section->order(), $entry->position];
        }

        return [PHP_INT_MAX, 0];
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
            if ($this->isUnroutedPage($page)) {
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
        $url = $this->urls->route($page->routeName, absolute: false);
        $children = $this->itemsOf($page->children, $group);
        $tabAddresses = array_map($this->urls->route(?, absolute: false), $page->tabRoutes);

        return NavigationItemData::from([
            'key' => $page->routeName,
            'label' => $page->label,
            'children' => $children,
            'isAtBottom' => $page->isAtBottom,
            'isInSidebar' => $page->isInSidebar,
            'icon' => $page->icon,
            'url' => $url,
            'entryUrl' => $page->entryRoute->map($this->urls->route(?, absolute: false))->getOrElse($url),
            'group' => $group,
            'addresses' => [$url, ...$tabAddresses],
        ]);
    }

    /**
     * The keys of the item whose address is the longest prefix of the request's path, with the keys of its parents.
     *
     * @param  list<NavigationItemData>  $items
     * @param  Request  $request
     * @return list<string>
     */
    private function currentKeysOf(array $items, Request $request): array
    {
        $path = '/'.trim($request->path(), '/');

        return $this->longestPrefixKeys($items, $path, [], [
            'length' => -1,
            'keys' => [],
        ])['keys'];
    }

    /**
     * The best match so far after walking the items and their children: its address length and its keys.
     *
     * @param  list<NavigationItemData>  $items
     * @param  string  $path
     * @param  list<string>  $parents
     * @param  array{length: int, keys: list<string>}  $best
     * @return array{length: int, keys: list<string>}
     */
    private function longestPrefixKeys(array $items, string $path, array $parents, array $best): array
    {
        $longest = $best;

        foreach ($items as $item) {
            $keys = [...$parents, $item->key];

            foreach ($item->addresses as $written) {
                $address = rtrim($written, '/');

                if ($this->isUnder($path, $address) && strlen($address) >= $longest['length']) {
                    $longest = [
                        'length' => strlen($address),
                        'keys' => $keys,
                    ];
                }
            }

            $longest = $this->longestPrefixKeys($item->children, $path, $keys, $longest);
        }

        return $longest;
    }

    /**
     * Whether the path is the address or lies below it on a path segment boundary; the root address matches only itself.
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
