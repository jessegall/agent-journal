<?php

declare(strict_types=1);

namespace Domain\Documents\Data;

use Domain\Documents\Enums\DocumentStatus;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;

/**
 * What changes on a document: each part left out stays as it is.
 */
final class UpdateDocumentData extends Data
{
    public function __construct(
        #[Max(200)]
        public readonly string|Optional $title = new Optional(),
        #[Max(400)]
        public readonly string|Optional $abstract = new Optional(),
        public readonly string|Optional $body = new Optional(),
        public readonly DocumentStatus|Optional $status = new Optional(),
    ) {}
}
