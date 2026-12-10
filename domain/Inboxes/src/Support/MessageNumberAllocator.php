<?php

declare(strict_types=1);

namespace Domain\Inboxes\Support;

use Domain\Inboxes\Models\Inbox;

/**
 * Gives a new message of an inbox its number: one more than the highest number of the inbox's messages, read while the
 * running command holds the inbox's lock.
 */
final class MessageNumberAllocator
{
    public static function next(Inbox $inbox): int
    {
        return (int) $inbox->messages()->max('number') + 1;
    }
}
