<?php

declare(strict_types=1);

namespace App\Http\Support;

use App\Http\Data\PanelItemData;
use App\Http\Data\PanelListData;
use App\Http\Requests\PanelListRequest;
use Illuminate\Support\Collection;

/**
 * Makes the list of a panel from its items: each group with as many pages of its items as the panel shows.
 */
final readonly class PanelListReader
{
    /**
     * How many items one page of a group holds.
     */
    private const int PAGE_SIZE = 10;

    public function __construct(private PanelListRequest $request) {}

    /**
     * The list of the items, group by group, without those older than the pages shown.
     *
     * @param  iterable<PanelItemData>  $items  in the order they stand within their group
     * @return PanelListData
     */
    public function listOf(iterable $items): PanelListData
    {
        $shown = [];
        $olderCounts = [];

        foreach (self::groupsOf($items) as $key => $group) {
            $limit = self::PAGE_SIZE * $this->request->pageCountOf($key);

            array_push($shown, ...$group->take($limit));

            if ($group->count() > $limit) {
                $olderCounts[$key] = $group->count() - $limit;
            }
        }

        return new PanelListData($shown, $olderCounts);
    }

    /**
     * The items by the key of their group, in the order the groups stand.
     *
     * @param  iterable<PanelItemData>  $items
     * @return Collection<string, Collection<int, PanelItemData>>
     */
    private static function groupsOf(iterable $items): Collection
    {
        return new Collection($items)
            ->sortBy(static fn (PanelItemData $item): int => $item->groupPosition())
            ->groupBy(static fn (PanelItemData $item): string => $item->groupKey());
    }
}
