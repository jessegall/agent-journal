<?php

declare(strict_types=1);

namespace App\Shell\Events;

use App\Bus\Results\DefersUntilCommit;
use App\States\Engine\Contracts\Work\CommandReceiptEvent;
use App\States\Engine\Enums\RefusalCode;

/**
 * A command's receipt kept its refusal, so a repeat of its request key is refused the same way.
 */
final readonly class CommandReceiptRefused implements CommandReceiptEvent, ShellEvent
{
    use DefersUntilCommit;

    public function __construct(
        public string $receiptId,
        public RefusalCode $code,
        public string|null $command = null,
    ) {}
}
