<?php

declare(strict_types=1);

namespace Domain\Documents\Data;

use Spatie\LaravelData\Data;

final class DraftBase extends Data
{
    public function __construct(
        public readonly string $documentId,
        public readonly int $baseRevisionNumber,
    ) {}
}
