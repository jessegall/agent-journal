<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The items of one page of a list, its pager, how many items the whole list holds, and the sections they stand in; none
 * for a page that is one list.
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
     */
    public function __construct(
        #[DataCollectionOf(ListPageItemData::class)]
        public readonly array $items,
        public readonly ListPagePagerData $pager,
        public readonly int $total,
        public readonly bool $isBlank,
        #[DataCollectionOf(ListSectionData::class)]
        public readonly array $sections,
    ) {}
}
