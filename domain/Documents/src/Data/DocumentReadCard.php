<?php

declare(strict_types=1);

namespace Domain\Documents\Data;

use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;

/**
 * Identifies a published document and its revision in a read result.
 */
final class DocumentReadCard extends Data
{
    public function __construct(
        public readonly int $number,
        #[Ulid]
        public readonly string $id,
        public readonly int $revision,
    ) {}

    /**
     * @return array{doc_id: int, document_id: string, revision: int}
     */
    public function toArray(): array
    {
        return [
            'doc_id' => $this->number,
            'document_id' => $this->id,
            'revision' => $this->revision,
        ];
    }
}
