<?php

declare(strict_types=1);

namespace App\Deprecated\Notifications\Events;

use App\Deprecated\Notifications\Contracts\NotificationReceiptEvent;
use App\Deprecated\Notifications\Events\NotificationEvent;

/**
 * A notification was marked read.
 *
 * @deprecated
 */
final readonly class NotificationReceiptRead implements NotificationEvent, NotificationReceiptEvent
{
    public function __construct(
        public string $receiptId,
    ) {}
}
