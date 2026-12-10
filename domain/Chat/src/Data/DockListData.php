<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;

/**
 * A chat's docked entries with only their safe facts, and whether more lie past them.
 *
 * @deprecated
 */
final class DockListData extends Data
{
    /**
     * @param  list<DockedSourceData>  $entries
     */
    public function __construct(
        #[Ulid]
        public readonly string $inboxId,
        #[DataCollectionOf(DockedSourceData::class)]
        public readonly array $entries,
        public readonly bool $hasMore,
    ) {}
}
