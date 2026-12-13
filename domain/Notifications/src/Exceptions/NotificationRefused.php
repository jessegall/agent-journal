<?php

declare(strict_types=1);

namespace Domain\Notifications\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;

/**
 * Thrown when a change to a notification is refused.
 */
final class NotificationRefused extends DomainRefusal
{
    /**
     * The refusal for moving a notification that has ended.
     */
    public static function ended(int $number, string $status): self
    {
        return new self('notification.ended', __('notifications.refused.ended', [
            'number' => $number,
            'status' => $status,
        ]));
    }
}
