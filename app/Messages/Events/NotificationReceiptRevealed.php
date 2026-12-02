<?php

declare(strict_types=1);

namespace App\Messages\Events;

use App\Notifications\Contracts\NotificationReceiptEvent;

/**
 * A hidden notification was shown again.
 */
final readonly class NotificationReceiptRevealed implements MessageEvent, NotificationReceiptEvent
{
    public function __construct(
        public string $receiptId,
    ) {}
}
