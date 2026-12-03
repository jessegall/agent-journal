<?php

declare(strict_types=1);

namespace App\Inboxes\Events;

use App\Bus\Results\DefersUntilCommit;

/**
 * An inbox took the name it is addressed by.
 */
final readonly class InboxNameBound implements InboxEvent
{
    use DefersUntilCommit;

    public function __construct(public string $inboxId, public string $name) {}
}
