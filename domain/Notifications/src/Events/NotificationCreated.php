<?php

declare(strict_types=1);

namespace Domain\Notifications\Events;

/**
 * A notification was created.
 */
final readonly class NotificationCreated implements NotificationEvent
{
    public function __construct(public string $notificationId, public int $number) {}
}
