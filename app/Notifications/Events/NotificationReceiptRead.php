<?php

declare(strict_types=1);

namespace App\Notifications\Events;

use App\Notifications\Contracts\NotificationReceiptEvent;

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
