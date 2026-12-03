<?php

declare(strict_types=1);

namespace App\Shell\Events;

use App\Bus\Results\DefersUntilCommit;
use App\States\Engine\Contracts\Work\CommandReceiptEvent;

/**
 * A command's receipt kept its reply, so a repeat of its request key replays it.
 */
final readonly class CommandReceiptCompleted implements CommandReceiptEvent, ShellEvent
{
    use DefersUntilCommit;

    public function __construct(
        public string $receiptId,
        public string|null $command = null,
    ) {}
}
