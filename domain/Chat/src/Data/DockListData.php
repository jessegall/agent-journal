<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;

/**
 * A chat's placements with only their safe facts, and whether more lie past them.
 */
final class DockListData extends Data
{
    /**
     * @param  list<DockedSourceData>  $placements
     */
    public function __construct(
        #[Ulid]
        public readonly string $inboxId,
        #[DataCollectionOf(DockedSourceData::class)]
        public readonly array $placements,
        public readonly bool $hasMore,
    ) {}
}
