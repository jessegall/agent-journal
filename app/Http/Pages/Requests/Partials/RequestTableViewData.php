<?php

declare(strict_types=1);

namespace App\Http\Pages\Requests\Partials;

use App\CommandRules\Enums\RequestStatus;
use App\Http\Components\Table\TablePaging;
use App\Http\Pages\Requests\Resolvers\RequestTableInput;
use App\Processes\Data\RequestRowData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class RequestTableViewData extends Data
{
    /**
     * @param  list<RequestRowData>  $rows
     * @param  list<RequestStatus>  $statuses
     */
    public function __construct(
        public readonly RequestTableInput $filters,
        public readonly TablePaging $paging,
        public readonly TableKeys $publicKeys,
        public readonly int $total,
        public readonly bool $hasRequests,
        public readonly array $statuses,
        public readonly bool $isPrivate,
        #[DataCollectionOf(RequestRowData::class)]
        public readonly array $rows,
    ) {}
}
