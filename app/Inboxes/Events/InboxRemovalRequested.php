<?php

declare(strict_types=1);

namespace App\Inboxes\Events;

use App\Bus\Results\DefersUntilCommit;

final readonly class InboxRemovalRequested implements InboxEvent
{
    use DefersUntilCommit;

    public function __construct(public string $inboxId) {}
}
