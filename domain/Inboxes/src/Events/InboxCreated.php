<?php

declare(strict_types=1);

namespace Domain\Inboxes\Events;

/**
 * An inbox was made.
 */
final readonly class InboxCreated implements InboxEvent
{
    public function __construct(
        public string $inboxId,
    ) {}
}
