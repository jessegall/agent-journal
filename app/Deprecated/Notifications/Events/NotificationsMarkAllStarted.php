<?php

declare(strict_types=1);

namespace App\Deprecated\Notifications\Events;

use App\Deprecated\Notifications\Contracts\NotificationsMarkAllEvent;
use App\Deprecated\Notifications\Events\NotificationEvent;

/**
 * Marking every notification read began, up to the sequence given.
 *
 * @deprecated
 */
final readonly class NotificationsMarkAllStarted implements NotificationEvent, NotificationsMarkAllEvent
{
    public function __construct(public string $scopeId, public int $through) {}
}
