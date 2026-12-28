<?php

declare(strict_types=1);

namespace Domain\Documents\Events;

/**
 * A draft was published as a document.
 */
final readonly class DocumentPublished implements DocumentWriterEvent
{
    /**
     * @param  string  $documentId
     * @param  int  $number
     * @param  string  $actorId  the actor who wrote it
     */
    public function __construct(public string $documentId, public int $number, public string $actorId) {}
}
