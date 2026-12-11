<?php

declare(strict_types=1);

namespace Domain\Comments\Data;

use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;

/**
 * What a new comment is made with.
 */
final class CreateCommentData extends Data
{
    public function __construct(
        #[Max(4000)]
        public readonly string $text,
        #[Max(64)]
        public readonly string $record,
        #[Ulid]
        public readonly string|null $answersCommentId = null,
    ) {}
}
