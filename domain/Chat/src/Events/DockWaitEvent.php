<?php

declare(strict_types=1);

namespace Domain\Chat\Events;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Records\Attributes\PlacedIn;
use Domain\Core\Inboxes\Models\Inbox;

/**
 * A card that waits for the viewer was docked in a chat, or closed there.
 */
#[PlacedIn(Inbox::class, 'inboxId')]
interface DockWaitEvent extends BusMessage
{
    /**
     * The inbox the card is docked in.
     */
    public string $inboxId { get; }
}
