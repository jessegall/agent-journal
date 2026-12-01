<?php

declare(strict_types=1);

namespace App\Http\View\Processes;

use App\CommandRules\Enums\RequestStatus;
use App\Processes\Data\RequestRowData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One page of command requests by the list's search, state and order, with how many match, the last page, whether
 * any request exists at all, and the states a request can be in.
 */
#[TypeScript]
final class RequestList extends Data
{
    /**
     * @param  list<RequestRowData>  $rows
     * @param  list<RequestStatus>  $statuses
     */
    public function __construct(
        #[DataCollectionOf(RequestRowData::class)]
        public readonly array $rows,
        public readonly int $total,
        public readonly int $page,
        public readonly int $lastPage,
        public readonly bool $hasRequests,
        public readonly array $statuses,
    ) {}
}
