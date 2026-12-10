<?php

declare(strict_types=1);

namespace Domain\Documents\Dtos;

use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Dto;

/**
 * A retained draft as recovery reads it: its text, the revision it was based on and why it was kept.
 *
 * @deprecated
 */
final class RetainedDraftView extends Dto
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $documentId,
        public readonly int $baseRevision,
        public readonly string $body,
        public readonly string $reason,
    ) {}
}
