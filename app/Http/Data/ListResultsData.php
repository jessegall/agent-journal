<?php

declare(strict_types=1);

namespace App\Http\Data;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use App\Http\Data\ListPageItemData;
use App\Http\Data\ListPagePagerData;

/**
 * The items of one page of a list, its pager and how many items the whole list holds.
 */
final class ListResultsData extends Data
{
    /**
     * @param  list<ListPageItemData>  $items
     */
    public function __construct(
        #[DataCollectionOf(ListPageItemData::class)]
        public readonly array $items,
        public readonly ListPagePagerData $pager,
        public readonly int $total,
        public readonly bool $isBlank,
    ) {}
}
