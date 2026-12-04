<?php

declare(strict_types=1);

namespace App\Agents\Data;

use App\Http\Pages\ListPage\Data\ListPageRowData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One page of an agent's records in one list, and how many match the search in all.
 */
#[TypeScript]
final class AgentRecordPageData extends Data
{
    /**
     * @param  list<ListPageRowData>  $rows
     */
    public function __construct(
        #[DataCollectionOf(ListPageRowData::class)]
        public readonly array $rows,
        public readonly int $total,
    ) {}
}
