<?php

declare(strict_types=1);

namespace Domain\Documents\Events;

use Domain\Documents\Contracts\DraftEvent;

/**
 * An open draft whose Markdown could not be published was kept for its author to repair: the open draft's id, its
 * document, and the id of the kept copy.
 *
 * @deprecated
 */
final readonly class DraftKept implements DocumentEvent, DraftEvent
{
    public function __construct(
        public string $draftId,
        public string $documentId,
        public string $keptDraftId,
    ) {}
}
