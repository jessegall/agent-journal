<?php

declare(strict_types=1);

namespace App\Inboxes\Events;

use App\Bus\Results\DefersUntilCommit;

/**
 * An inbox was opened.
 */
final readonly class InboxOpened implements InboxEvent
{
    use DefersUntilCommit;

    public function __construct(public string $inboxId) {}
}
