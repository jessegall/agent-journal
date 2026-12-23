<?php

declare(strict_types=1);

namespace Domain\Chat\Events;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Records\Attributes\PlacedIn;
use Domain\Core\Inboxes\Models\Inbox;

/**
 * Something happened to a record docked in a chat.
 */
#[PlacedIn(Inbox::class, 'inboxId')]
interface DockItemEvent extends BusMessage
{
    /**
     * The inbox the record is docked in.
     */
    public string $inboxId { get; }

    /**
     * The id of the docked item the event is about.
     */
    public string $dockItemId { get; }
}
