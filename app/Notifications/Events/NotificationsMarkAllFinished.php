<?php

declare(strict_types=1);

namespace App\Notifications\Events;

use App\Notifications\Contracts\NotificationsMarkAllEvent;

/**
 * Marking every notification read finished.
 *
 * @deprecated
 */
final readonly class NotificationsMarkAllFinished implements NotificationEvent, NotificationsMarkAllEvent
{
    public function __construct(public string $scopeId) {}
}
