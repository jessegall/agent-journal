<?php

declare(strict_types=1);

namespace Domain\Notifications\Enums;

/**
 * Where a notification stands.
 */
enum NotificationStatus: string
{
    case Unread = 'unread';
    case Read = 'read';

    /**
     * Whether the notification has ended.
     */
    public function isEnded(): bool
    {
        return false;
    }
}
