<?php

declare(strict_types=1);

namespace Domain\Terminals\Events;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Records\Attributes\PlacedIn;
use Domain\Core\Inboxes\Models\Inbox;

/**
 * Something happened to the run of a chat on a connected machine.
 */
#[PlacedIn(Inbox::class, 'inboxId')]
interface MachineRunEvent extends BusMessage
{
    /**
     * The id of the inbox of the chat.
     */
    public string $inboxId { get; }
}
