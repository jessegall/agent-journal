<?php

declare(strict_types=1);

namespace App\Inboxes\Events;

/**
 * An inbox forwards what it receives to its members from now on.
 *
 * @deprecated
 */
final readonly class InboxForwardingStarted implements InboxEvent
{
    public function __construct(public string $inboxId) {}
}
