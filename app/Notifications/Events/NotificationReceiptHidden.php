<?php

declare(strict_types=1);

namespace App\Notifications\Events;

use App\Messages\Events\MessageEvent;
use App\Notifications\Contracts\NotificationReceiptEvent;

/**
 * A notification was hidden.
 */
final readonly class NotificationReceiptHidden implements MessageEvent, NotificationReceiptEvent
{
    public function __construct(
        public string $receiptId,
    ) {}
}
