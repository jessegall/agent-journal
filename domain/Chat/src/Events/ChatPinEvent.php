<?php

declare(strict_types=1);

namespace Domain\Chat\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * Something happened to what is pinned at the top of a chat.
 */
interface ChatPinEvent extends BusMessage
{
    /**
     * The inbox of the chat.
     */
    public string $inboxId { get; }

    /**
     * The id of the pin the event is about.
     */
    public string $pinId { get; }
}
