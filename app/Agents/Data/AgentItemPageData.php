<?php

declare(strict_types=1);

namespace App\Agents\Data;

use App\Http\Pages\ListPage\Data\ListPageItemData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One page of an agent's records in one list, and how many match the search in all.
 *
 * @deprecated
 */
#[TypeScript]
final class AgentItemPageData extends Data
{
    /**
     * @param  list<ListPageItemData>  $items
     */
    public function __construct(
        #[DataCollectionOf(ListPageItemData::class)]
        public readonly array $items,
        public readonly int $total,
        public readonly string $search = '',
        public readonly int $page = 1,
    ) {}
}
