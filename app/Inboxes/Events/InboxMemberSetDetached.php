<?php

declare(strict_types=1);

namespace App\Inboxes\Events;

/**
 * A set of members no longer addresses its inbox; the inbox keeps its members and messages.
 */
final readonly class InboxMemberSetDetached implements InboxEvent
{
    public function __construct(public string $inboxId, public string $memberKey) {}
}
