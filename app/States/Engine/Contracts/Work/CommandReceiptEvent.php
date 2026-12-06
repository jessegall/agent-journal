<?php

declare(strict_types=1);

namespace App\States\Engine\Contracts\Work;

use App\States\Contracts\Events\Event;
use App\States\StateEntity;

/**
 * A change to a command receipt: every event of it implements this, so a listener typed on it receives them all.
 */
interface CommandReceiptEvent extends Event, StateEntity
{
    public string $receiptId { get; }

    public string|null $command { get; }
}
