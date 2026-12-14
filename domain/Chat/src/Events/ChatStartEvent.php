<?php

declare(strict_types=1);

namespace Domain\Chat\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * Something about how a chat was started.
 */
interface ChatStartEvent extends BusMessage
{
    /**
     * The inbox of the chat.
     */
    public string $inboxId { get; }
}
