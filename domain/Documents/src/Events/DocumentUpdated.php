<?php

declare(strict_types=1);

namespace Domain\Documents\Events;

/**
 * A document changed.
 */
final readonly class DocumentUpdated implements DocumentEvent
{
    public function __construct(public string $documentId, public int $number) {}
}
