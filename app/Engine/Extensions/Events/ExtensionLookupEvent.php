<?php

declare(strict_types=1);

namespace App\Engine\Extensions\Events;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Records\Attributes\PlacedIn;
use App\Engine\Records\Attributes\RecordScoped;

/**
 * Something that happened to a user's own look at a link.
 */
#[RecordScoped]
#[PlacedIn(property: 'actorId', type: 'actor')]
interface ExtensionLookupEvent extends BusMessage
{
    /**
     * The actor who looks.
     */
    public string $actorId { get; }
}
