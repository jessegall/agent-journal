<?php

declare(strict_types=1);

namespace App\Notifications\Events;

use App\Bus\Results\DefersUntilCommit;
use App\Notifications\Contracts\NotificationReceiptEvent;

/**
 * A notification was hidden.
 */
final readonly class NotificationReceiptHidden implements NotificationEvent, NotificationReceiptEvent
{
    use DefersUntilCommit;

    public function __construct(
        public string $receiptId,
    ) {}
}
