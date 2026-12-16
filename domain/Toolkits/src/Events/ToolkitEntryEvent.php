<?php

declare(strict_types=1);

namespace Domain\Toolkits\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * Something happened to a catalogue entry.
 */
interface ToolkitEntryEvent extends BusMessage
{
    /**
     * The id of the entry the event is about.
     */
    public string $entryId { get; }

    /**
     * The entry's version after the event.
     */
    public int $version { get; }
}
