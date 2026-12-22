<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The list of a panel beside a page: the first items of each of its groups, with how many older ones each group has.
 */
#[TypeScript]
final class PanelListData extends JournalData
{
    /**
     * @param  list<PanelItemData>  $items  group by group
     * @param  array<string, int>  $olderCounts  how many items of a group are left out, by its key; a whole group is not named
     * @param  Option<ListPagePagerData>  $pager  the way to the other pages; none for a list of one page
     */
    public function __construct(
        #[DataCollectionOf(PanelItemData::class)]
        public readonly array $items,
        public readonly array $olderCounts,
        public readonly Option $pager = new None(),
    ) {}

    /**
     * The list as one page of a longer one.
     */
    public function withPager(ListPagePagerData $pager): self
    {
        return clone ($this, ['pager' => new Some($pager)]);
    }
}
