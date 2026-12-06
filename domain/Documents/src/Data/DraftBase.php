<?php

declare(strict_types=1);

namespace Domain\Documents\Data;

final readonly class DraftBase
{
    public function __construct(
        public string $documentId,
        public int $baseRevisionNumber,
    ) {}
}
