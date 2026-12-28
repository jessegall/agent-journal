<?php

declare(strict_types=1);

namespace App\Http\AppContext\Resolvers;

use App\Engine\Domains\DomainRegistry;
use App\Engine\Domains\NavigationEntry;
use App\Engine\Domains\NavigationGroup;
use App\Engine\Domains\NavigationItem;
use App\Engine\Options\Option;
use App\Enums\Icon;
use App\Http\AppContext\JournalPages;
use App\Http\AppContext\NavigationData;
use App\Http\AppContext\NavigationGroupData;
use App\Http\AppContext\NavigationItemData;
use App\Http\Pages\Contracts\PageResolver;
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
        private JournalPages $pages,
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
        $path = '/'.trim($this->request->path(), '/');

        return $this->currentKeysIn($this->entries(), $path, [], [
            'length' => -1,
            'keys' => [],
        ])['keys'];
    }

    /**
     * The side navigation: what each registered domain puts in it, then the app's own pages.
     */
    private function navigationOf(): NavigationData
    {
        $items = [];

        $groups = [NavigationGroupData::from([
            'key' => self::GROUP,
            'label' => __('core.navigation.journal'),
        ])];

        foreach ($this->entries() as $entry) {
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
     * The sorted navigation entries of each enabled domain, then the app's own pages.
     *
     * @return list<NavigationEntry>
     */
    private function entries(): array
    {
        $entries = [];

        foreach ($this->domains->domains() as $domain) {
            $entries = [...$entries, ...$domain->navigation()->entries];
        }

        usort($entries, self::compareEntries(...));

        return [
            ...$entries,
            new NavigationItem('help', __('core.http.help.title'), Icon::Help, isAtBottom: true),
            ...$this->pages->all(),
        ];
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
                $longest = $this->currentKeysIn($entry->items, $path, $parents, $longest);

                continue;
            }

            if ($this->isUnroutedPage($entry)) {
                continue;
            }

            $keys = [...$parents, $entry->routeName];

            $addresses = [
                $this->urls->route($entry->routeName, absolute: false),
                ...array_map($this->urls->route(?, absolute: false), $entry->tabRoutes),
            ];

            foreach ($addresses as $written) {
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
