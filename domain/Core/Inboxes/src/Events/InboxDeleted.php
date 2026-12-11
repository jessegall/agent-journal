<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Events;

/**
 * An inbox was removed, with its members, messages and uploads.
 */
final readonly class InboxDeleted implements InboxEvent
{
    public function __construct(
        public string $inboxId,
    ) {}
}
