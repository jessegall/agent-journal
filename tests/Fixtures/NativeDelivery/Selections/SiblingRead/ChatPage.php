<?php

declare(strict_types=1);

namespace Tests\Fixtures\NativeDelivery\Selections\SiblingRead;

use App\Http\Attributes\DataResolver;
use Inertia\OptionalProp;

/**
 * A chat whose unread count is read through the members it also builds, or through the inbox alone.
 */
final class ChatPage
{
    public function __construct(
        #[DataResolver(ChatMembersResolver::class)]
        public readonly OptionalProp|ChatMembersData $members,
        #[DataResolver(UnreadThroughMembersResolver::class)]
        public readonly OptionalProp|int $unreadCount,
        #[DataResolver(InboxUnreadResolver::class)]
        public readonly OptionalProp|int $inboxUnread,
    ) {}
}
