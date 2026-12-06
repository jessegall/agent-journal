<?php

declare(strict_types=1);

namespace Domain\Documents\Contracts;

use App\States\Contracts\Events\Event;
use Domain\Documents\DocumentEntity;

/**
 * A fact about one open draft of a document, named by that draft's id, so a reader follows its own draft alone.
 */
interface DraftEvent extends DocumentEntity, Event
{
    public string $documentId { get; }

    public string $draftId { get; }
}
