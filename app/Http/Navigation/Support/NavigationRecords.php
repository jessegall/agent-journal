<?php

declare(strict_types=1);

namespace App\Http\Navigation\Support;

use App\Http\Contracts\HomeDestination;
use App\Http\Navigation\Contracts\NavigationRecords as NavigationRecordsContract;
use App\Http\Navigation\Data\NavigationCountsData;
use App\Http\Navigation\Data\NavigationData;
use App\Http\Navigation\Data\NavigationGroupData;
use App\Http\Navigation\Data\NavigationItemData;
use App\Support\ClientDeclarations;
use App\Support\Declarations\RegisteredNavigation;
use App\Support\Navigation\NavigationCandidate;
use App\Support\Navigation\NavigationIndex;
use App\Support\Navigation\NavigationIndexBuilder;
use Illuminate\Contracts\Container\Container;
use Illuminate\Contracts\Routing\UrlGenerator;
use Illuminate\Http\Request;
use Psr\Log\LoggerInterface;
use Spatie\LaravelData\Optional;
use Throwable;

/**
 * The navigation for the actor of this request, read from one index built again for each call: the tree, the current
 * item and the counts all come from the same gated, merged and pruned items, so a revoked grant leaves all three.
 */
final readonly class NavigationRecords implements NavigationRecordsContract
{
    /**
     * The route of the Home item, which also stands for the page Home opens.
     */
    private const string HOME_ROUTE = 'home';

    public function __construct(
        private NavigationIndexBuilder $merge,
        private ClientDeclarations $declarations,
        private Container $container,
        private UrlGenerator $urls,
        private LoggerInterface $log,
        private HomeDestination $home,
    ) {}

    public function tree(Request $request): NavigationData
    {
        $index = $this->merge->index();

        return NavigationData::from([
            'items' => array_map(fn (NavigationCandidate $root) => $this->itemData($root), $index->roots),
            'groups' => array_map(
                fn (string $key) => NavigationGroupData::from([
                    'key' => $key,
                    'label' => $this->declarations->sidebarGroup($key)->label,
                ]),
                $index->groupKeys(),
            ),
            'current' => $this->current($request, $index),
        ]);
    }

    /**
     * Every visible counted item's count, by key, also of an item a reader lists; a count that fails is logged and
     * left out.
     */
    public function counts(): NavigationCountsData
    {
        $counts = [];

        foreach ($this->merge->index()->counted() as $candidate) {
            $key = $candidate->key();

            try {
                $counts[$key] = $this->container
                    ->make((string) $candidate->navigation->navigationItem->count)
                    ->count();
            } catch (Throwable $failure) {
                $this->log->error(
                    "The count of {$key} failed: {$failure->getMessage()}",
                    ['key' => $key, 'exception' => $failure],
                );
            }
        }

        return NavigationCountsData::from(['counts' => $counts]);
    }

    private function itemData(NavigationCandidate $candidate): NavigationItemData
    {
        $navigation = $candidate->navigation;
        $children = array_map(fn (NavigationCandidate $child) => $this->itemData($child), $candidate->children);
        $firstChildUrl = $children === [] || $children[0]->url instanceof Optional ? null : $children[0]->url;

        // A value the item does not have is left out, so its key is absent in the browser.
        $payloads = array_filter([
            'key' => $navigation->key,
            'label' => $navigation->navigationItem->label,
            'children' => $children,
            'isAtBottom' => $navigation->navigationItem->isAtBottom,
            'isCounted' => $navigation->navigationItem->count !== null,
            'isInSidebar' => $navigation->navigationItem->isInSidebar,
            'icon' => $navigation->navigationItem->icon,
            'url' => $this->url($navigation, $firstChildUrl, $candidate),
            'group' => $navigation->navigationItem->group,
        ], fn (mixed $optionalField) => $optionalField !== null);

        return NavigationItemData::from($payloads);
    }

    private function urlOf(string $routeName, NavigationCandidate $candidate): string
    {
        $navigation = $candidate->navigation;
        $url = $this->urls->route($routeName, $navigation->navigationItem->routeValues, false);
        $query = $navigation->navigationItem->queryValues;

        if ($query === []) {
            return $url;
        }

        return $url.'?'.http_build_query($query);
    }

    /**
     * The keys from the root down to the item that matches this request best: the most route and query values
     * matched, then the deepest, then the lowest key.
     *
     * @return list<string>
     */
    private function current(Request $request, NavigationIndex $index): array
    {
        $best = [];
        $bestRank = null;

        foreach ($index->entries() as $candidate) {
            $score = $this->matchScore($candidate, $request);

            if ($score < 0) {
                continue;
            }

            $rank = [
                $score,
                $candidate->depth(),
                $candidate->key(),
            ];

            if ($bestRank === null || $this->outranks($rank, $bestRank)) {
                [$best, $bestRank] = [
                    $candidate->path,
                    $rank,
                ];
            }
        }

        if ($best === []) {
            return $this->homePathAt($request, $index);
        }

        return $best;
    }

    /**
     * The Home item's keys on a page at or under the address Home opens, such as the page a domain makes the
     * journal's front; none anywhere else.
     *
     * @return list<string>
     */
    private function homePathAt(Request $request, NavigationIndex $index): array
    {
        $front = $this->home->address();
        $path = '/'.ltrim($request->path(), '/');

        if ($front === null || ($path !== $front && ! str_starts_with($path, rtrim($front, '/').'/'))) {
            return [];
        }

        foreach ($index->entries() as $candidate) {
            if ($candidate->navigation->routeName === self::HOME_ROUTE) {
                return $candidate->path;
            }
        }

        return [];
    }

    /**
     * Whether a match ranks above the best so far: more values matched, then deeper, then a lower key.
     *
     * @param  array{int, int, string}  $rank
     * @param  array{int, int, string}  $bestRank
     */
    private function outranks(array $rank, array $bestRank): bool
    {
        return ([
            $rank[0],
            $rank[1],
            $bestRank[2],
        ] <=> [
            $bestRank[0],
            $bestRank[1],
            $rank[2],
        ]) > 0;
    }

    /**
     * How well an item matches the request: below zero when its page's route is not the current one or a value
     * differs, otherwise the number of route and query values it names.
     */
    private function matchScore(NavigationCandidate $candidate, Request $request): int
    {
        $navigation = $candidate->navigation;

        $route = $request->route();

        if ($navigation->routeName === null || $route === null || $route->getName() !== $navigation->routeName) {
            return -1;
        }

        $routeArguments = [
            ...$navigation->navigationItem->routeValues,
            ...$navigation->navigationItem->queryValues,
        ];

        $actual = [
            ...$request->query->all(),
            ...$request->route()->parameters(),
        ];

        foreach ($routeArguments as $name => $optionalField) {
            if ((string) ($actual[$name] ?? '') !== $optionalField) {
                return -1;
            }
        }

        return count($routeArguments);
    }

    private function url(
        RegisteredNavigation $navigation,
        string|null $firstChildUrl,
        NavigationCandidate $candidate,
    ): string|null {
        if ($navigation->routeName === null) {
            return $firstChildUrl;
        }

        return $this->urlOf($navigation->routeName, $candidate);
    }
}
