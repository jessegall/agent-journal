<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Events;

/**
 * An inbox was changed.
 */
final readonly class InboxUpdated implements InboxEvent
{
    public function __construct(
        public string $inboxId,
    ) {}
}
