<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * Something happened to an inbox or its members.
 */
interface InboxEvent extends BusMessage
{
    /**
     * The inbox the event happened in.
     */
    public string $inboxId { get; }
}
