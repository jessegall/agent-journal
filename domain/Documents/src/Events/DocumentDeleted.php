<?php

declare(strict_types=1);

namespace Domain\Documents\Events;

use App\Engine\Records\Events\RecordDeletedEvent;
use App\Engine\Records\RecordReference;
use Domain\Documents\Models\Document;
use Override;

/**
 * A document was deleted.
 */
final readonly class DocumentDeleted implements DocumentWriterEvent, RecordDeletedEvent
{
    /**
     * @param  string  $documentId
     * @param  int  $number
     * @param  string  $actorId  the actor who wrote it
     */
    public function __construct(public string $documentId, public int $number, public string $actorId) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function deletedRecord(): RecordReference
    {
        return RecordReference::to(Document::class, $this->documentId);
    }
}
