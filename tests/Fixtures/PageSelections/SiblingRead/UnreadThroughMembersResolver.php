<?php

declare(strict_types=1);

namespace Tests\Fixtures\PageSelections\SiblingRead;

/**
 * Counts the unread messages after building every member of the chat.
 */
final class UnreadThroughMembersResolver
{
    public function __construct(private readonly ChatMembersResolver $members) {}

    /**
     * The unread count of the chat's members.
     */
    public function resolve(): int
    {
        return count($this->members->resolve());
    }
}
