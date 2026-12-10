<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Events;

use App\Deprecated\States\Engine\Contracts\Work\CommandReceiptEvent;
use App\Deprecated\States\Engine\Enums\RefusalCode;
use App\Deprecated\Shell\Events\ShellEvent;

/**
 * A command's receipt kept its refusal, so a repeat of its request key is refused the same way.
 *
 * @deprecated
 */
final readonly class CommandReceiptRefused implements CommandReceiptEvent, ShellEvent
{
    public function __construct(
        public string $receiptId,
        public RefusalCode $code,
        public string|null $command = null,
    ) {}
}
