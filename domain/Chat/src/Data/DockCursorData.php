<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;

/**
 * What a dock page's token carries, encrypted: whom and which conversation it was given for, the last entry read
 * or the end, and when it expires.
 *
 * @deprecated
 */
final class DockCursorData extends Data
{
    public function __construct(
        public readonly string $viewer,
        public readonly string $conversation,
        public readonly string|null $assignedAt,
        #[Ulid]
        public readonly string|null $entryId,
        public readonly bool $hasEnded,
        public readonly int $expires,
    ) {}
}
