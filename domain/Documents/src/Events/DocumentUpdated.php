<?php

declare(strict_types=1);

namespace Domain\Documents\Events;

/**
 * A document changed.
 */
final readonly class DocumentUpdated implements DocumentWriterEvent
{
    /**
     * @param  string  $documentId
     * @param  int  $number
     * @param  string  $actorId  the actor who wrote it
     */
    public function __construct(public string $documentId, public int $number, public string $actorId) {}
}
