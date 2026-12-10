<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Events;

use App\Deprecated\States\Engine\Contracts\Work\CommandReceiptEvent;
use App\Deprecated\Shell\Events\ShellEvent;

/**
 * A command's receipt kept its reply, so a repeat of its request key replays it.
 *
 * @deprecated
 */
final readonly class CommandReceiptCompleted implements CommandReceiptEvent, ShellEvent
{
    public function __construct(
        public string $receiptId,
        public string|null $command = null,
    ) {}
}
