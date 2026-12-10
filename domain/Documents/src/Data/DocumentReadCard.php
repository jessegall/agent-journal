<?php

declare(strict_types=1);

namespace Domain\Documents\Data;

use Spatie\LaravelData\Attributes\MapOutputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;

/**
 * Identifies a published document and its revision in a read result.
 *
 * @deprecated
 */
final class DocumentReadCard extends Data
{
    public function __construct(
        #[MapOutputName('doc_id')]
        public readonly int $number,
        #[Ulid, MapOutputName('document_id')]
        public readonly string $id,
        public readonly int $revision,
    ) {}
}
