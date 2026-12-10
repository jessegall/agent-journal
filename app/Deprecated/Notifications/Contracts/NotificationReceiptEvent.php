<?php

declare(strict_types=1);

namespace App\Deprecated\Notifications\Contracts;

use App\Deprecated\States\Contracts\Events\Event;

/**
 * A change to a notification receipt: every event of it implements this, so a listener typed on it receives them all.
 *
 * @deprecated
 */
interface NotificationReceiptEvent extends Event
{
    public string $receiptId { get; }
}
