<?php

declare(strict_types=1);

namespace App\Shell\Events;

use App\States\Engine\Contracts\Work\CommandReceiptEvent;
use App\States\Events\EngineEvent;

/**
 * A command's receipt kept its reply, so a repeat of its request key replays it.
 */
final readonly class CommandReceiptCompleted implements CommandReceiptEvent, EngineEvent
{
    public function __construct(
        public string $receiptId,
    ) {}
}
