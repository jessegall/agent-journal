<?php

declare(strict_types=1);

namespace Domain\Documents\Events;

/**
 * A document was created.
 */
final readonly class DocumentCreated implements DocumentEvent
{
    public function __construct(public string $documentId, public int $number) {}
}
