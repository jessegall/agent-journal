<?php

declare(strict_types=1);

namespace App\Http\AppContext\Resolvers;

use App\Engine\Domains\DomainRegistry;
use App\Engine\Domains\NavigationEntry;
use App\Engine\Domains\NavigationGroup;
use App\Engine\Domains\NavigationItem;
use App\Enums\Icon;
use App\Http\AppContext\NavigationData;
use App\Http\AppContext\NavigationGroupData;
use App\Http\AppContext\NavigationItemData;
use App\Http\Pages\Contracts\PageResolver;
use Illuminate\Http\Request;
use Illuminate\Routing\Router;
use Illuminate\Routing\UrlGenerator;
use Override;

/**
 * The side navigation: the pages each enabled domain declares, then the app's own, the one the request is on marked
 * current.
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
    ) {}

    /**
     * The navigation of the request's page.
     */
    #[Override]
    public function resolve(): NavigationData
    {
        return $this->navigationOf($this->request);
    }

    /**
     * The side navigation: what each registered domain puts in it, then the app's own pages, the one the request is on
     * marked current.
     */
    private function navigationOf(Request $request): NavigationData
    {
        $entries = [];

        foreach ($this->domains->domains() as $domain) {
            $entries = [
                ...$entries,
                ...$domain->navigation()->entries,
            ];
        }

        $appPages = new NavigationItem('settings', __('core.app_context.navigation.navigation_of.label.settings'), Icon::Settings);
        $items = [];

        $groups = [NavigationGroupData::from([
            'key' => self::GROUP,
            'label' => __('core.app_context.navigation.navigation_of.label.journal'),
        ])];

        foreach ([
            ...$entries,
            $appPages,
        ] as $entry) {
            if ($entry instanceof NavigationGroup) {
                $groups[] = NavigationGroupData::from(['key' => $entry->key, 'label' => $entry->label]);

                $items = [
                    ...$items,
                    ...$this->itemsOf($entry->items, $entry->key),
                ];

                continue;
            }

            $items = [
                ...$items,
                ...$this->itemsOf([$entry], self::GROUP),
            ];
        }

        $current = $this->currentKeysOf($items, $request);

        return NavigationData::from(['items' => $items, 'groups' => $groups, 'current' => $current]);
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

            $url = $this->urls->route($page->routeName, absolute: false);
            $children = $this->itemsOf($page->children, $group);
            $key = $page->routeName;

            $items[] = NavigationItemData::from([
                'key' => $key,
                'label' => $page->label,
                'children' => $children,
                'isAtBottom' => false,
                'isCounted' => false,
                'isInSidebar' => true,
                'icon' => $page->icon,
                'url' => $url,
                'group' => $group,
            ]);
        }

        return $items;
    }

    /**
     * The keys of the items the request's route is, children included.
     *
     * @param  list<NavigationItemData>  $items
     * @param  Request  $request
     * @return list<string>
     */
    private function currentKeysOf(array $items, Request $request): array
    {
        $keys = [];

        foreach ($items as $item) {
            $childKeys = $this->currentKeysOf($item->children, $request);

            if ($this->isCurrent($childKeys, $request, $item)) {
                $keys = [
                    ...$keys,
                    $item->key,
                    ...$childKeys,
                ];
            }
        }

        return $keys;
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

    /**
     * Whether the item or one of its children is the current page.
     *
     * @param  array<array-key, mixed>  $childKeys
     * @param  Request  $request
     * @param  NavigationItemData  $item
     * @return bool
     *
     * @phpstan-assert-if-false =array{} $childKeys
     */
    private function isCurrent(array $childKeys, Request $request, NavigationItemData $item): bool
    {
        return $childKeys !== [] || $request->routeIs($item->key);
    }
}
