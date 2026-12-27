<?php

declare(strict_types=1);

namespace Domain\Terminals\Events;

use App\Engine\Records\Attributes\PlacedIn;
use Domain\Core\Inboxes\Models\Inbox;

/**
 * A terminal begins or stops to wait for its user: until it may go on with a chat, or for an answer to its driver.
 */
#[PlacedIn(Inbox::class, 'inboxId')]
interface TerminalWaitEvent extends TerminalChatEvent
{
    /**
     * The inbox of the chat.
     */
    public string $inboxId { get; }
}
