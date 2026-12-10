<?php

declare(strict_types=1);

namespace Domain\Documents\Events;

use App\Http\Contracts\ListSubjectFact;
use App\Http\Navigation\Contracts\ClientUpdate;
use Domain\Documents\Concerns\ChangesDocumentList;
use Domain\Documents\Contracts\DraftEvent;

/**
 * A draft of a document was closed. It carries ids and numbers, never the text.
 *
 * @deprecated
 */
final readonly class DocumentClosed implements ClientUpdate, DocumentEvent, DraftEvent, ListSubjectFact
{
    use ChangesDocumentList;

    public function __construct(
        public string $documentId,
        public int $number,
        public int $revisionNumber,
        public string $draftId,
    ) {}
}
