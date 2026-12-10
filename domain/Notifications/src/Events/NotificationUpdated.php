<?php

declare(strict_types=1);

namespace Domain\Notifications\Events;

/**
 * A notification changed.
 */
final readonly class NotificationUpdated implements NotificationEvent
{
    public function __construct(public string $notificationId, public int $number) {}
}
