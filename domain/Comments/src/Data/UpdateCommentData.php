<?php

declare(strict_types=1);

namespace Domain\Comments\Data;

use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;

/**
 * What changes on a comment: each part left out stays as it is.
 */
final class UpdateCommentData extends Data
{
    public function __construct(
        #[Max(4000)]
        public readonly string|Optional $text = new Optional(),
        #[Max(64)]
        public readonly string|Optional $record = new Optional(),
    ) {}
}
