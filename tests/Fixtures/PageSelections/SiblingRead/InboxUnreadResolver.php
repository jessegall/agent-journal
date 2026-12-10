<?php

declare(strict_types=1);

namespace Tests\Fixtures\PageSelections\SiblingRead;

/**
 * Asks the reader's inbox for its unread count, building nothing beside it.
 */
final class InboxUnreadResolver
{
    /**
     * The unread count of the inbox.
     */
    public function resolve(): int
    {
        return 3;
    }
}
