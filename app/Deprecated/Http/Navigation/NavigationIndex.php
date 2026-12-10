<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Navigation;

use App\Deprecated\Http\Navigation\NavigationCandidate;
/**
 * The navigation of one request, gated, merged, deduplicated, pruned and ordered: the one list the tree, the current
 * item and the counts are all read from, built again for every request so a revoked grant shows at once.
 *
 * @deprecated
 */
final readonly class NavigationIndex
{
    /**
     * @param  list<NavigationCandidate>  $roots  in display order
     */
    public function __construct(public array $roots) {}

    /**
     * Every item of the index, each root followed by the items below it.
     *
     * @return list<NavigationCandidate>
     */
    public function entries(): array
    {
        $trees = array_map(fn (NavigationCandidate $root) => $root->withDescendants(), $this->roots);

        return array_merge([], ...$trees);
    }

    /**
     * The items that show a count.
     *
     * @return list<NavigationCandidate>
     */
    public function counted(): array
    {
        $entries = array_filter(
            $this->entries(),
            fn (NavigationCandidate $candidate) => $candidate->isCounted(),
        );

        return array_values($entries);
    }

    /**
     * The full keys of the sidebar groups its roots join, in the order the roots show them.
     *
     * @return list<string>
     */
    public function groupKeys(): array
    {
        $grouped = array_filter($this->roots, fn (NavigationCandidate $root) => $root->isGrouped());

        $groups = array_map(fn (NavigationCandidate $root) => $root->group(), $grouped);
        $unique = array_unique($groups);

        return array_values($unique);
    }
}
