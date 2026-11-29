<?php

declare(strict_types=1);

namespace App\Events\Inboxes;

/**
 * An inbox forwards what it receives to its members from now on.
 */
final readonly class InboxForwardingStarted implements InboxEvent
{
    public function __construct(public string $inboxId) {}
}
