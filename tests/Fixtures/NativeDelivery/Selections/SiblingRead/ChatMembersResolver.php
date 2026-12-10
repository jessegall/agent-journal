<?php

declare(strict_types=1);

namespace Tests\Fixtures\NativeDelivery\Selections\SiblingRead;

/**
 * Builds the members of the chat with their diagnostics.
 */
final class ChatMembersResolver
{
    public function resolve(): ChatMembersData
    {
        return new ChatMembersData(['ada'], 3);
    }
}
