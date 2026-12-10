<?php

declare(strict_types=1);

namespace App\Deprecated\States\Engine\Contracts\Work;

use App\Deprecated\States\Contracts\Events\Event;

/**
 * A change to a command receipt: every event of it implements this, so a listener typed on it receives them all.
 *
 * @deprecated
 */
interface CommandReceiptEvent extends Event
{
    public string $receiptId { get; }

    public string|null $command { get; }
}
