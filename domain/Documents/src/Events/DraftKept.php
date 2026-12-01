<?php

declare(strict_types=1);

namespace Domain\Documents\Events;

final readonly class DraftKept implements DocumentEvent
{
    public function __construct(
        public string $draftId,
        public string $documentId,
    ) {}
}
