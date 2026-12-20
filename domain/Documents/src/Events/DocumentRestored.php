<?php

declare(strict_types=1);

namespace Domain\Documents\Events;

/**
 * A document got the text of an earlier revision again.
 */
final readonly class DocumentRestored implements DocumentEvent
{
    public function __construct(public string $documentId, public int $number) {}
}
