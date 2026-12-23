<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Events;

use Domain\Core\Inboxes\Contracts\InboxMembershipEvent;

/**
 * An actor stopped being a member of an inbox.
 */
final readonly class InboxMemberRemoved implements InboxEvent, InboxMembershipEvent
{
    public function __construct(
        public string $inboxId,
        public string $memberId,
    ) {}
}
