<?php

declare(strict_types=1);

namespace Domain\Documents\Events;

/**
 * A document was created.
 */
final readonly class DocumentCreated implements DocumentWriterEvent
{
    /**
     * @param  string  $documentId
     * @param  int  $number
     * @param  string  $actorId  the actor who wrote it
     */
    public function __construct(public string $documentId, public int $number, public string $actorId) {}
}
