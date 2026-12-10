<?php

declare(strict_types=1);

namespace App\Inboxes\Events;

/**
 * @deprecated
 */
final readonly class InboxRemovalRequested implements InboxEvent
{
    public function __construct(public string $inboxId) {}
}
