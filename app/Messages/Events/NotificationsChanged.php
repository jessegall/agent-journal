<?php

declare(strict_types=1);

namespace App\Messages\Events;

use App\Bus\Results\DefersUntilCommit;

/**
 * The receipts or the unread count of one notification scope changed; it names the scope and nothing it shows.
 */
final readonly class NotificationsChanged implements MessageEvent
{
    use DefersUntilCommit;

    public function __construct(
        public string $scopeId,
    ) {}
}
