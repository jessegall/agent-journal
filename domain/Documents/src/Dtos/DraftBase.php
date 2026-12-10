<?php

declare(strict_types=1);

namespace Domain\Documents\Dtos;

use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Dto;

/**
 * @deprecated
 */
final class DraftBase extends Dto
{
    public function __construct(
        #[Ulid]
        public readonly string $documentId,
        public readonly int $baseRevisionNumber,
    ) {}
}
