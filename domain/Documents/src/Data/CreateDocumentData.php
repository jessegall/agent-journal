<?php

declare(strict_types=1);

namespace Domain\Documents\Data;

use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Data;

/**
 * What a new document is made with.
 */
final class CreateDocumentData extends Data
{
    public function __construct(
        #[Max(200)]
        public readonly string $title,
        #[Max(400)]
        public readonly string $abstract,
        public readonly string $body,
    ) {}
}
