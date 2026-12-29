<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The items of one page of a list, its pager, how many items the whole list holds, and the sections they stand in; none
 * for a page that is one list. Records that belong to somebody stand in groups by whose they are, within a section when
 * the page has those.
 */
#[TypeScript]
final class ListResultsData extends JournalData
{
    /**
     * @param  list<ListPageItemData>  $items
     * @param  ListPagePagerData  $pager
     * @param  int  $total
     * @param  bool  $isBlank
     * @param  list<ListSectionData>  $sections
     * @param  list<ListGroupData>  $groups
     * @param  Option<string>  $found  how many records a search left in how many groups, in words
     * @param  int  $hiddenGroupCount  how many groups of a list without sections it leaves out until a user opens them
     */
    public function __construct(
        #[DataCollectionOf(ListPageItemData::class)]
        public readonly array $items,
        public readonly ListPagePagerData $pager,
        public readonly int $total,
        public readonly bool $isBlank,
        #[DataCollectionOf(ListSectionData::class)]
        public readonly array $sections,
        #[DataCollectionOf(ListGroupData::class)]
        public readonly array $groups,
        public readonly Option $found,
        public readonly int $hiddenGroupCount = 0,
    ) {}
}
