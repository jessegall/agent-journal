<?php

declare(strict_types=1);

namespace Domain\Documents\Events;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Records\Attributes\PlacedIn;
use Domain\Documents\Models\Document;

/**
 * Something happened to a document.
 */
#[PlacedIn(Document::class, 'documentId')]
#[PlacedIn(property: 'actorId', type: 'actor')]
interface DocumentEvent extends BusMessage
{
    /**
     * The id of the document the event is about.
     */
    public string $documentId { get; }

    /**
     * The number the record goes by.
     */
    public int $number { get; }
}
