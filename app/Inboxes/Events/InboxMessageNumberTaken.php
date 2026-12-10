<?php

declare(strict_types=1);

namespace App\Inboxes\Events;

/**
 * An inbox gave out the number of its next message.
 *
 * @deprecated
 */
final readonly class InboxMessageNumberTaken implements InboxEvent
{
    public function __construct(
        public string $inboxId,
    ) {}
}
