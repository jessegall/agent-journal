<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use Domain\Chat\Enums\ScrollReadStatus;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A page of a chat's entries older than the one asked from, oldest first, and whether older ones still exist.
 *
 * @deprecated
 */
#[TypeScript]
final class ChatItemsPageData extends Data
{
    /**
     * @param  list<ChatEntryData>  $entries
     */
    public function __construct(
        #[DataCollectionOf(ChatEntryData::class)]
        public readonly array $entries,
        public readonly bool $hasOlder,
        public readonly ScrollReadStatus|Optional $status,
        public readonly string|Optional $scope,
        public readonly int|Optional $requestId,
        public readonly bool $hasNewer = false,
    ) {}
}
