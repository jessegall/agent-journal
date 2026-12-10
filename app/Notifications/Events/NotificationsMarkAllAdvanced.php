<?php

declare(strict_types=1);

namespace App\Notifications\Events;

use App\Notifications\Contracts\NotificationsMarkAllEvent;

/**
 * Marking every notification read reached the sequence given.
 *
 * @deprecated
 */
final readonly class NotificationsMarkAllAdvanced implements NotificationEvent, NotificationsMarkAllEvent
{
    public function __construct(public string $scopeId, public int $sequence) {}
}
