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

    public function isEnded(): bool
    {
        return false;
    }
}
