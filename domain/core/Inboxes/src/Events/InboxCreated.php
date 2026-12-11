<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Events;

/**
 * An inbox was made.
 */
final readonly class InboxCreated implements InboxEvent
{
    public function __construct(
        public string $inboxId,
    ) {}
}
