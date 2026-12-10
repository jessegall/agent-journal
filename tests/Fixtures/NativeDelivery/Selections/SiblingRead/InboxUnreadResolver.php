<?php

declare(strict_types=1);

namespace Tests\Fixtures\NativeDelivery\Selections\SiblingRead;

/**
 * Asks the reader's inbox for its unread count, building nothing beside it.
 */
final class InboxUnreadResolver
{
    public function resolve(): int
    {
        return 3;
    }
}
