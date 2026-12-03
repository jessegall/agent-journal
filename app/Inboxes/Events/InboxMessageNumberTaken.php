<?php

declare(strict_types=1);

namespace App\Inboxes\Events;

use App\Bus\Results\DefersUntilCommit;

/**
 * An inbox gave out the number of its next message.
 */
final readonly class InboxMessageNumberTaken implements InboxEvent
{
    use DefersUntilCommit;

    public function __construct(
        public string $inboxId,
    ) {}
}
