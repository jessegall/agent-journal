<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Requests\Log\Data;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;
use App\Deprecated\Http\Requests\Log\Data\RequestLogListItemData;

/**
 * @deprecated
 */
#[TypeScript]
final class OlderRequestsData extends Data
{
    /** @param list<RequestLogListItemData> $items */
    public function __construct(
        #[DataCollectionOf(RequestLogListItemData::class)]
        public readonly array $items,
        #[Ulid]
        public readonly string|null $nextBeforeId = null,
    ) {}
}
