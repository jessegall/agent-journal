<?php

declare(strict_types=1);

namespace App\Notifications\Events;

use App\Messages\Events\MessageEvent;
use App\Notifications\Contracts\NotificationReceiptEvent;

/**
 * A notification was marked read.
 */
final readonly class NotificationReceiptRead implements MessageEvent, NotificationReceiptEvent
{
    public function __construct(
        public string $receiptId,
    ) {}
}
