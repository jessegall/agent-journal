<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Events;

/**
 * An inbox was changed.
 */
abstract readonly class InboxUpdated implements InboxEvent
{
    public function __construct(
        public string $inboxId,
    ) {}
}
