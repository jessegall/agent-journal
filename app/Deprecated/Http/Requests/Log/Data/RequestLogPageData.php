<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Requests\Log\Data;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;
use App\Deprecated\Http\Requests\Log\Data\RequestLogListItemData;

/**
 * A page of the request log, newest first: its rows, how many requests the log keeps and how many match the filters,
 * and the oldest row's id when an older page follows.
 *
 * @deprecated
 */
#[TypeScript]
final class RequestLogPageData extends Data
{
    /**
     * @param  list<RequestLogListItemData>  $items
     */
    public function __construct(
        #[DataCollectionOf(RequestLogListItemData::class)]
        public readonly array $items,
        public readonly int $total,
        public readonly int $matching,
        public readonly int $limit,
        public readonly int $slowMs,
        #[Ulid]
        public readonly string|null $nextBeforeId = null,
    ) {}
}
