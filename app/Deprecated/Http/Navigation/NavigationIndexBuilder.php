<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Navigation;

use App\Deprecated\Http\Navigation\Contracts\NavigationChildren;
use App\Deprecated\Http\Navigation\Support\ClientOwnerAvailability;
use App\Deprecated\Support\ClientDeclarationSet;
use App\Deprecated\Support\Declarations\RegisteredNavigation;
use Illuminate\Contracts\Container\Container;
use Psr\Log\LoggerInterface;
use App\Deprecated\Http\Navigation\NavigationIndex;
use App\Deprecated\Http\Navigation\NavigationCandidate;

/**
 * Builds this request's navigation index: gates each item before its children are read, merges the declared children
 * with those a reader lists, drops a listed item whose key is declared, listed twice or repeats an ancestor, then
 * prunes headings left empty and orders every level, so install order never shows.
 *
 * @deprecated
 */
final readonly class NavigationIndexBuilder
{
    public function __construct(
        private ClientDeclarationSet $declarations,
        private Container $container,
        private LoggerInterface $log,
        private ClientOwnerAvailability $owners,
    ) {}

    public function index(): NavigationIndex
    {
        $occurrences = [];
        $contributionPaths = [];
        $gathered = [];

        foreach ($this->declarations->navigation() as $root) {
            array_push($gathered, ...$this->gathered($root, [], null, $occurrences, $contributionPaths));
        }

        $dropped = $this->droppedContributions($occurrences, $contributionPaths);
        $ordered = $this->orderedRoots($gathered, $dropped);

        return new NavigationIndex($ordered);
    }

    /**
     * The item as the actor may see it, with every child it has this request, or nothing when a check refuses it.
     *
     * @param  list<string>  $above
     * @param  array<string, list<int|null>>  $occurrences  the contributions each key was met in, null for declared
     * @param  array<int, list<string>>  $contributionPaths
     * @return list<NavigationCandidate>
     */
    private function gathered(
        RegisteredNavigation $navigation,
        array $above,
        int|null $contribution,
        array &$occurrences,
        array &$contributionPaths,
    ): array {
        if (! $this->isVisible($navigation)) {
            return [];
        }

        $path = [
            ...$above,
            $navigation->key,
        ];

        $occurrences[$navigation->key][] = $contribution;

        // A listed item repeating an ancestor's key would list itself again without end: it is dropped, unread.
        if ($this->isNavigationAncestor($navigation, $above)) {
            return [new NavigationCandidate($navigation, $path, [], $contribution)];
        }

        $children = [];

        foreach ($navigation->children as $child) {
            array_push($children, ...$this->gathered($child, $path, $contribution, $occurrences, $contributionPaths));
        }

        foreach ($this->listedChildren($navigation) as $child) {
            $listed = count($contributionPaths);

            $contributionPaths[$listed] = [
                ...$path,
                $child->key,
            ];

            array_push($children, ...$this->gathered($child, $path, $listed, $occurrences, $contributionPaths));
        }

        return [new NavigationCandidate($navigation, $path, $children, $contribution)];
    }

    /**
     * The contributions to drop: a declared key wins over a listed one, and two listed items with one key are both
     * dropped, so no install order chooses between them. Each is logged with its owner and path.
     *
     * @param  array<string, list<int|null>>  $occurrences
     * @param  array<int, list<string>>  $paths
     * @return array<int, true>
     */
    private function droppedContributions(array $occurrences, array $paths): array
    {
        $declaredKeys = array_fill_keys($this->declaredKeys(), true);
        $dropped = [];

        foreach ($occurrences as $key => $contributions) {
            $listed = array_filter($contributions, fn (int|null $contribution = null) => $contribution !== null);

            $hasListedItems = $listed !== [];

            if (! $hasListedItems) {
                continue;
            }

            if ($this->hasUncontestedKey($key, $contributions, $declaredKeys)) {
                continue;
            }

            foreach ($listed as $contribution) {
                $dropped[$contribution] = true;
                $path = implode(' > ', $paths[$contribution]);

                $this->log->warning(
                    "The navigation item {$key} listed at {$path} was dropped: its key is declared or listed twice.",
                    ['key' => $key, 'path' => $paths[$contribution]],
                );
            }
        }

        return $dropped;
    }

    /**
     * @param  list<int|null>  $contributions
     * @param  array<string, true>  $declaredKeys
     */
    private function hasUncontestedKey(string $key, array $contributions, array $declaredKeys): bool
    {
        return count($contributions) === 1 && ! array_key_exists($key, $declaredKeys);
    }

    /**
     * Home first, then the groups by the lowest position of their visible roots, then group key, then position, then
     * key, so equal positions keep one order.
     *
     * @param  list<NavigationCandidate>  $roots
     * @return list<NavigationCandidate>
     */
    private function rootsInOrder(array $roots): array
    {
        $groupPositions = [];

        foreach ($roots as $root) {
            $groupPositions[$root->group()] = min($groupPositions[$root->group()] ?? PHP_INT_MAX, $root->position());
        }

        usort(
            $roots,
            fn (NavigationCandidate $one, NavigationCandidate $other) => self::orderOf($one, $groupPositions)
                <=> self::orderOf($other, $groupPositions),
        );

        return $roots;
    }

    private function isVisible(RegisteredNavigation $navigation): bool
    {
        return $this->owners->isAvailable($navigation->owner);
    }

    /**
     * The children the item's reader lists this request, checked as its domain's; none without a reader.
     *
     * @return list<RegisteredNavigation>
     */
    private function listedChildren(RegisteredNavigation $navigation): array
    {
        if ($navigation->navigationItem->childrenResolver === null) {
            return [];
        }

        $resolver = $this->container->make($navigation->navigationItem->childrenResolver);

        if (! $this->isNavigationChildren($resolver)) {
            return [];
        }

        return $this->declarations->childrenOf($navigation, $resolver->children());
    }

    /**
     * Every declared key, also of an item hidden from this actor, so a listed item never takes a declared key.
     *
     * @return list<string>
     */
    private function declaredKeys(): array
    {
        $keys = array_map(fn (RegisteredNavigation $root) => $root->keys(), $this->declarations->navigation());

        return array_merge([], ...$keys);
    }

    /**
     * Where a root goes: home first, then by its group's place, its group, its own place and its key.
     *
     * @param  array<string, int>  $groupPositions
     * @return list<bool|int|string>
     */
    private static function orderOf(NavigationCandidate $root, array $groupPositions): array
    {
        return [
            ! $root->isHome(),
            $groupPositions[$root->group()],
            $root->group(),
            $root->position(),
            $root->key(),
        ];
    }

    /**
     * @param  list<NavigationCandidate>  $gathered
     * @param  array<int, true>  $dropped
     * @return list<NavigationCandidate>
     */
    private function orderedRoots(array $gathered, array $dropped): array
    {
        $roots = [];

        foreach ($gathered as $root) {
            array_push($roots, ...$root->withoutDropped($dropped));
        }

        return $this->rootsInOrder($roots);
    }

    /** @phpstan-assert-if-true NavigationChildren $resolver */
    private function isNavigationChildren(mixed $resolver): bool
    {
        return $resolver instanceof NavigationChildren;
    }

    /** @param  array<array-key, mixed>  $above */
    private function isNavigationAncestor(
        RegisteredNavigation $navigation,
        array $above,
    ): bool {
        return in_array($navigation->key, $above, true);
    }
}
