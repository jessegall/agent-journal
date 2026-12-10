<?php

declare(strict_types=1);

namespace Tests\Fixtures\PageSelections\SiblingRead;

/**
 * Builds the members of the chat.
 */
final class ChatMembersResolver
{
    /**
     * The names of the chat's members.
     *
     * @return list<string>
     */
    public function resolve(): array
    {
        return ['ada'];
    }
}
