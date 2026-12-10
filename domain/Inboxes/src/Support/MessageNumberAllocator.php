<?php

declare(strict_types=1);

namespace Domain\Inboxes\Support;

use Domain\Inboxes\Models\Inbox;

/**
 * Returns the next number of an inbox's messages, read while the command holds the inbox's lock.
 */
final class MessageNumberAllocator
{
    /**
     * The number for the inbox's next message.
     */
    public static function next(Inbox $inbox): int
    {
        return (int) $inbox->messages()->max('number') + 1;
    }
}
