<?php

declare(strict_types=1);

namespace Tests\Fixtures\NativeDelivery\Selections\SiblingRead;

/**
 * Counts the unread messages after building every member of the chat.
 */
final class UnreadThroughMembersResolver
{
    public function __construct(private readonly ChatMembersResolver $members) {}

    public function resolve(): int
    {
        return $this->members->resolve()->unread;
    }
}
