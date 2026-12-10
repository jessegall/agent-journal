<?php

declare(strict_types=1);

namespace Domain\Notifications\Events;

/**
 * A notification was deleted.
 */
final readonly class NotificationDeleted implements NotificationEvent
{
    public function __construct(public string $notificationId, public int $number) {}
}
