<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Events;

/**
 * A member changed its membership of an inbox, such as hiding the inbox from its open chats.
 */
final readonly class InboxMemberUpdated implements InboxEvent
{
    public function __construct(
        public string $inboxId,
        public string $memberId,
    ) {}
}
