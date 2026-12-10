<?php

declare(strict_types=1);

namespace Domain\Comments\Resources;

use Spatie\LaravelData\Data;

/**
 * A comment as it is sent out.
 */
final class CommentResource extends Data
{
    public function __construct(
        public readonly string $id,
        public readonly string $actorId,
        public readonly int $number,
        public readonly string $text,
        public readonly string $record,
    ) {}
}
