<?php

declare(strict_types=1);

namespace Domain\Documents\Events;

use App\Bus\Results\DefersUntilCommit;
use App\Http\Navigation\Contracts\ClientUpdate;
use Domain\Documents\Contracts\DraftEvent;

/**
 * A draft of a document was closed. It carries ids and numbers, never the text.
 */
final readonly class DocumentClosed implements ClientUpdate, DocumentEvent, DraftEvent
{
    use DefersUntilCommit;

    public function __construct(
        public string $documentId,
        public int $number,
        public int $revisionNumber,
        public string $draftId,
    ) {}
}
