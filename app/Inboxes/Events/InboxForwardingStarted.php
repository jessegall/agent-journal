<?php

declare(strict_types=1);

namespace App\Inboxes\Events;

use App\Bus\Results\DefersUntilCommit;

/**
 * An inbox forwards what it receives to its members from now on.
 */
final readonly class InboxForwardingStarted implements InboxEvent
{
    use DefersUntilCommit;

    public function __construct(public string $inboxId) {}
}
