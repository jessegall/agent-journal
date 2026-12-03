<?php

declare(strict_types=1);

namespace App\Notifications\Events;

use App\Bus\Results\DefersUntilCommit;
use App\Notifications\Contracts\NotificationsMarkAllEvent;

/**
 * Marking every notification read began, up to the sequence given.
 */
final readonly class NotificationsMarkAllStarted implements NotificationEvent, NotificationsMarkAllEvent
{
    use DefersUntilCommit;

    public function __construct(public string $scopeId, public int $through) {}
}
