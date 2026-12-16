<?php

declare(strict_types=1);

namespace Domain\Toolkits\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * Something happened to what a profile chose from the catalogue.
 */
interface ToolkitSelectionEvent extends BusMessage
{
    /**
     * The id of the selection the event is about.
     */
    public string $selectionId { get; }

    /**
     * The selection's version after the event.
     */
    public int $version { get; }
}
