<?php

declare(strict_types=1);

namespace App\Shell\Events;

use App\Bus\Results\DefersUntilCommit;
use App\States\Engine\Contracts\Work\CommandReceiptEvent;

/**
 * A command's receipt expired: it keeps no reply, so a repeat of its request key runs the command again.
 */
final readonly class CommandReceiptExpired implements CommandReceiptEvent, ShellEvent
{
    use DefersUntilCommit;

    public function __construct(
        public string $receiptId,
        public string|null $command = null,
    ) {}
}
