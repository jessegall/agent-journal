<?php

declare(strict_types=1);

namespace Domain\Documents\Events;

use Domain\Documents\Contracts\DraftEvent;

/**
 * A draft was saved at a new version. It carries ids and the version, never the text.
 *
 * @deprecated
 */
final readonly class DocumentDraftSaved implements DocumentEvent, DraftEvent
{
    public function __construct(public string $documentId, public int $version, public string $draftId) {}
}
