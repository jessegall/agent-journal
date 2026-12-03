<?php

declare(strict_types=1);

namespace App\Notifications\Events;

use App\Bus\Results\DefersUntilCommit;
use App\Notifications\Contracts\NotificationReceiptEvent;

/**
 * A notification was marked read.
 */
final readonly class NotificationReceiptRead implements NotificationEvent, NotificationReceiptEvent
{
    use DefersUntilCommit;

    public function __construct(
        public string $receiptId,
    ) {}
}
