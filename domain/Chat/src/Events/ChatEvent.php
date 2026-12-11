<?php

declare(strict_types=1);

namespace Domain\Chat\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * Something happened in a chat.
 */
interface ChatEvent extends BusMessage
{
    /**
     * The inbox the event happened in.
     */
    public string $inboxId { get; }

    /**
     * The id of the mark the event is about.
     */
    public string $markId { get; }
}
