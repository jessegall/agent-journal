<?php

declare(strict_types=1);

namespace App\Http\Requests\Log\Data;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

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
