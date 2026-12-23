<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Events;

use Domain\Core\Inboxes\Contracts\InboxMembershipEvent;

/**
 * An actor became a member of an inbox.
 */
final readonly class InboxMemberAdded implements InboxEvent, InboxMembershipEvent
{
    public function __construct(
        public string $inboxId,
        public string $memberId,
    ) {}
}
