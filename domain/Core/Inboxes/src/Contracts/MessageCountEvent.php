<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Contracts;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Records\Attributes\PlacedIn;
use Domain\Core\Inboxes\Models\Inbox;

/**
 * A change of how many messages of an inbox a member has not read: one came or went, or one was read or is unread again.
 */
#[PlacedIn(Inbox::class, 'inboxId')]
interface MessageCountEvent extends BusMessage
{
    /**
     * The inbox the event happened in.
     */
    public string $inboxId { get; }
}
