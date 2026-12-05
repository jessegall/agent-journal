<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use Domain\Chat\Enums\DockedStatus;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;

/**
 * One entry as a list shows it: which source, its title when the caller may read it, and whether it shows.
 */
final class DockedSourceData extends Data
{
    public function __construct(
        #[Ulid]
        public readonly string $entryId,
        public readonly string $type,
        #[Ulid]
        public readonly string $sourceId,
        public readonly string $title,
        public readonly DockedStatus $status,
    ) {}
}
