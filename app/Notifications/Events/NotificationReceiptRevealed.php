<?php

declare(strict_types=1);

namespace App\Notifications\Events;

use App\Bus\Results\DefersUntilCommit;
use App\Notifications\Contracts\NotificationReceiptEvent;

/**
 * A hidden notification was shown again.
 */
final readonly class NotificationReceiptRevealed implements NotificationEvent, NotificationReceiptEvent
{
    use DefersUntilCommit;

    public function __construct(
        public string $receiptId,
    ) {}
}
