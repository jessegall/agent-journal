<?php

declare(strict_types=1);

namespace Domain\Documents\Events;

use App\Actors\ActorReference;
use App\Bus\Results\DefersUntilCommit;
use App\Http\Navigation\Contracts\ClientUpdate;
use Domain\Documents\Contracts\DraftEvent;

/**
 * A document's draft was opened. It carries the document, never the text or the draft token.
 */
final readonly class DocumentOpened implements ClientUpdate, DocumentEvent, DraftEvent
{
    use DefersUntilCommit;

    public function __construct(
        public string $documentId,
        public int $number,
        public string $draftId,
        public ActorReference $author,
        public int $version,
    ) {}
}
