<?php

declare(strict_types=1);

namespace Domain\Terminals\Events;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Records\Attributes\PlacedIn;
use Domain\Core\Inboxes\Models\Inbox;

/**
 * The settings the driver of a terminal chat runs on changed.
 */
#[PlacedIn(Inbox::class, 'inboxId')]
interface TerminalSettingsEvent extends BusMessage
{
    /**
     * The inbox of the chat.
     */
    public string $inboxId { get; }
}
