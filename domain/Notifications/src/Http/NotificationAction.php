<?php

declare(strict_types=1);

namespace Domain\Notifications\Http;

use App\Engine\Domains\Concerns\ComparesSelf;
use Domain\Notifications\Enums\NotificationStatus;

/**
 * The action of a notification's reader: Mark read while it is unread, Mark unread after.
 */
enum NotificationAction: string
{
    use ComparesSelf;
    case MarkRead = 'read';
    case MarkUnread = 'unread';

    /**
     * The action a notification in this status offers.
     */
    public static function offeredFor(NotificationStatus $status): self
    {
        return match ($status) {
            NotificationStatus::Unread => self::MarkRead,
            NotificationStatus::Read => self::MarkUnread,
        };
    }

    /**
     * The action's word on its button.
     */
    public function label(): string
    {
        return match ($this) {
            self::MarkRead => __('notifications.action.label.mark_read'),
            self::MarkUnread => __('notifications.action.label.mark_unread'),
        };
    }

    /**
     * The status the action moves the notification to.
     */
    public function status(): NotificationStatus
    {
        return match ($this) {
            self::MarkRead => NotificationStatus::Read,
            self::MarkUnread => NotificationStatus::Unread,
        };
    }
}
