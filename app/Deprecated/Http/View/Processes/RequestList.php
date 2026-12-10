<?php

declare(strict_types=1);

namespace App\Deprecated\Http\View\Processes;

use App\Deprecated\Http\Pages\ListPage\Data\ListPagePagerData;
use App\Deprecated\Processes\Data\RequestListItemData;
use App\Deprecated\Shell\Enums\RequestStatus;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One page of command requests by the list's search, state and order, with how many match, the last page, whether
 * any request exists at all, and the states a request can be in.
 *
 * @deprecated
 */
#[TypeScript]
final class RequestList extends Data
{
    /**
     * @param  list<RequestListItemData>  $items
     * @param  list<RequestStatus>  $statuses
     */
    public function __construct(
        #[DataCollectionOf(RequestListItemData::class)]
        public readonly array $items,
        public readonly int $total,
        public readonly ListPagePagerData $pager,
        public readonly bool $hasRequests,
        public readonly array $statuses,
    ) {}
}
