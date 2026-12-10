<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Events;

use App\Deprecated\States\Engine\Contracts\Work\CommandReceiptEvent;
use App\Deprecated\Shell\Events\ShellEvent;

/**
 * A command's receipt expired: it keeps no reply, so a repeat of its request key runs the command again.
 *
 * @deprecated
 */
final readonly class CommandReceiptExpired implements CommandReceiptEvent, ShellEvent
{
    public function __construct(
        public string $receiptId,
        public string|null $command = null,
    ) {}
}
