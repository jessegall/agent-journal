<?php

declare(strict_types=1);

namespace Domain\Notifications\Enums;

use App\Engine\Domains\Concerns\EndsOnce;

/**
 * Where a notification stands.
 */
enum NotificationStatus: string
{
    use EndsOnce;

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
