<?php

declare(strict_types=1);

namespace App\Inboxes\Events;

/**
 * An inbox took the name it is addressed by.
 */
final readonly class InboxNameBound implements InboxEvent
{
    public function __construct(public string $inboxId, public string $name) {}
}
