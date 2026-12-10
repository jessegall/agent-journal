<?php

declare(strict_types=1);

namespace App\Deprecated\Notifications\Events;

use App\Deprecated\Notifications\Contracts\NotificationsMarkAllEvent;
use App\Deprecated\Notifications\Events\NotificationEvent;

/**
 * Marking every notification read reached the sequence given.
 *
 * @deprecated
 */
final readonly class NotificationsMarkAllAdvanced implements NotificationEvent, NotificationsMarkAllEvent
{
    public function __construct(public string $scopeId, public int $sequence) {}
}
