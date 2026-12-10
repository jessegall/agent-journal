<?php

declare(strict_types=1);

namespace Tests\Fixtures\PageSelections\SiblingRead;

use App\Http\Attributes\DataResolver;
use App\Http\Pages\PageObject;
use Inertia\OptionalProp;

/**
 * A chat whose unread count is read through the members it also builds, or through the inbox alone.
 */
final class ChatPage extends PageObject
{
    #[DataResolver(ChatMembersResolver::class)]
    public OptionalProp|string $members;

    #[DataResolver(UnreadThroughMembersResolver::class)]
    public OptionalProp|int $unreadCount;

    #[DataResolver(InboxUnreadResolver::class)]
    public OptionalProp|int $inboxUnread;

    /**
     * The page under the fixture's pages.
     */
    public function component(): string
    {
        return 'chat/Index';
    }
}
