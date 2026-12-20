<?php

declare(strict_types=1);

namespace Domain\Documents\Events;

/**
 * A draft was published as a document.
 */
final readonly class DocumentPublished implements DocumentEvent
{
    public function __construct(public string $documentId, public int $number) {}
}
