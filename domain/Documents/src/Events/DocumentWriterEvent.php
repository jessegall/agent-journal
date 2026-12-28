<?php

declare(strict_types=1);

namespace Domain\Documents\Events;

use App\Engine\Records\Attributes\PlacedIn;

/**
 * A change of a document that happens at the actor who made it, such as a report an agent hands in.
 */
#[PlacedIn(property: 'actorId', type: 'actor')]
interface DocumentWriterEvent extends DocumentEvent
{
    public string $actorId { get; }
}
