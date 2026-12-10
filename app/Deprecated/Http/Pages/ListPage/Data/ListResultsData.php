<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\ListPage\Data;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;
use App\Deprecated\Http\Pages\ListPage\Data\ListPageItemData;
use App\Deprecated\Http\Pages\ListPage\Data\ListPagePagerData;

/**
 * What a list holds now: the rows of the page shown, where that page stands, how many rows match, and whether the list
 * holds nothing at all.
 *
 * @deprecated
 */
#[TypeScript]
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
