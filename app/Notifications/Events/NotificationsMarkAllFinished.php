<?php

declare(strict_types=1);

namespace App\Notifications\Events;

use App\Bus\Results\DefersUntilCommit;
use App\Notifications\Contracts\NotificationsMarkAllEvent;

/**
 * Marking every notification read finished.
 */
final readonly class NotificationsMarkAllFinished implements NotificationEvent, NotificationsMarkAllEvent
{
    use DefersUntilCommit;

    public function __construct(public string $scopeId) {}
}
