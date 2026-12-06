<?php

declare(strict_types=1);

namespace App\Inboxes\Events;

use App\Bus\Results\DefersUntilCommit;

/**
 * A set of members no longer addresses its inbox; the inbox keeps its members and messages.
 */
final readonly class InboxMemberSetDetached implements InboxEvent
{
    use DefersUntilCommit;

    public function __construct(public string $inboxId, public string $memberKey) {}
}
