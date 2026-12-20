<?php

declare(strict_types=1);

namespace Domain\Documents\Events;

/**
 * An actor started a document that nobody else sees yet.
 */
final readonly class DocumentDrafted implements DocumentEvent
{
    public function __construct(public string $documentId, public int $number) {}
}
