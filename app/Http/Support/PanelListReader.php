<?php

declare(strict_types=1);

namespace App\Http\Support;

use App\Http\Data\PanelItemData;
use App\Http\Data\PanelListData;
use App\Http\Requests\PanelListRequest;
use Closure;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Support\Collection;

/**
 * Makes the list of a panel from the places of its items: each group with as many pages as the panel shows, building
 * only the items the panel does not hold as they are now.
 */
#[Scoped]
final readonly class PanelListReader
{
    /**
     * How many items one page of a group holds.
     */
    private const int PAGE_SIZE = 10;

    public function __construct(private PanelListRequest $request) {}

    /**
     * The list of the entries, group by group, without those older than the pages shown. An entry whose item is gone by
     * the time it is built is left out.
     *
     * @param  iterable<PanelListEntry>  $entries  in the order they stand within their group
     * @param  Closure(list<string>): iterable<PanelItemData>  $build  the items of the keys, in any order
     * @return PanelListData
     */
    public function listOf(iterable $entries, Closure $build): PanelListData
    {
        $groups = self::groupsOf($entries);
        $shown = $this->shownOf($groups);
        $missing = $this->missingOf($shown);
        $items = $this->itemsOf($missing, $build);

        $keys = self::keysOf($shown, $missing, $items);
        $olderCounts = $this->olderCountsOf($groups);

        return PanelListData::from([
            'items' => $items,
            'keys' => $keys,
            'olderCounts' => $olderCounts,
        ]);
    }

    /**
     * The entries on the pages shown, group by group.
     *
     * @param  Collection<string, Collection<int, PanelListEntry>>  $groups
     * @return list<PanelListEntry>
     */
    private function shownOf(Collection $groups): array
    {
        $shown = [];

        foreach ($groups as $key => $group) {
            array_push($shown, ...$group->take($this->limitOf($key)));
        }

        return $shown;
    }

    /**
     * How many entries of each group are older than the pages shown.
     *
     * @param  Collection<string, Collection<int, PanelListEntry>>  $groups
     * @return array<string, int>
     */
    private function olderCountsOf(Collection $groups): array
    {
        return $groups
            ->map(fn (Collection $group, string $key): int => max(0, $group->count() - $this->limitOf($key)))
            ->all();
    }

    /**
     * How many items of the group the panel shows at most: its pages, and never fewer than it shows now.
     */
    private function limitOf(string $group): int
    {
        return max(self::PAGE_SIZE * $this->request->pageCountOf($group), $this->request->shownCountOf($group));
    }

    /**
     * The keys of the shown entries, without those that had to be built and whose record is gone.
     *
     * @param  list<PanelListEntry>  $shown
     * @param  list<PanelListEntry>  $missing
     * @param  list<PanelItemData>  $items
     * @return list<string>
     */
    private static function keysOf(array $shown, array $missing, array $items): array
    {
        $missingKeys = array_column($missing, 'key');
        $builtKeys = array_column($items, 'key');
        $goneKeys = array_diff($missingKeys, $builtKeys);
        $shownKeys = array_column($shown, 'key');

        return array_values(array_diff($shownKeys, $goneKeys));
    }

    /**
     * The entries whose item the panel does not hold as it is now.
     *
     * @param  list<PanelListEntry>  $entries
     * @return list<PanelListEntry>
     */
    private function missingOf(array $entries): array
    {
        $missing = array_filter($entries, $this->isMissing(...));

        return array_values($missing);
    }

    /**
     * Whether the panel does not hold the item of the entry as it is now.
     */
    private function isMissing(PanelListEntry $entry): bool
    {
        return ! $this->request->holds($entry->key, $this->digestOf($entry));
    }

    /**
     * The digest of what the item of the entry shows in this list.
     */
    private function digestOf(PanelListEntry $entry): string
    {
        return $entry->digestAt($this->request->path());
    }

    /**
     * The items of the entries in their order, each with the version by which the panel says it holds it.
     *
     * @param  list<PanelListEntry>  $entries
     * @param  Closure(list<string>): iterable<PanelItemData>  $build
     * @return list<PanelItemData>
     */
    private function itemsOf(array $entries, Closure $build): array
    {
        if ($entries === []) {
            return [];
        }

        $built = new Collection($build(array_column($entries, 'key')))->keyBy('key');
        $items = [];

        foreach ($entries as $entry) {
            foreach ($built->only([$entry->key]) as $item) {
                $items[] = $item->ofVersion($this->digestOf($entry));
            }
        }

        return $items;
    }

    /**
     * The entries by the key of their group, in the order the groups stand.
     *
     * @param  iterable<PanelListEntry>  $entries
     * @return Collection<string, Collection<int, PanelListEntry>>
     */
    private static function groupsOf(iterable $entries): Collection
    {
        return new Collection($entries)
            ->sortBy(static fn (PanelListEntry $entry): int => $entry->groupPosition())
            ->groupBy(static fn (PanelListEntry $entry): string => $entry->groupKey());
    }
}
