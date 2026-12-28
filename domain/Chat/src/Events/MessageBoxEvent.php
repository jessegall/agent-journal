<?php

declare(strict_types=1);

namespace Domain\Chat\Events;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Records\Attributes\PlacedIn;
use Domain\Core\Inboxes\Models\Inbox;

/**
 * The boxes in a chat changed that hold what its agent and other agents write to each other.
 */
#[PlacedIn(Inbox::class, 'inboxId')]
interface MessageBoxEvent extends BusMessage
{
    /**
     * The inbox of the chat that shows the box.
     */
    public string $inboxId { get; }
}
