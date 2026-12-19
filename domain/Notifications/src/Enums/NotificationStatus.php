<?php

declare(strict_types=1);

namespace Domain\Notifications\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use App\Engine\Domains\Concerns\StaysEnded;
use App\Http\Data\ListPageItemData;
use App\Http\Enums\IconMark;
use App\Http\Enums\StateTone;

/**
 * The status of a notification.
 */
enum NotificationStatus: string
{
    use ComparesSelf;
    use StaysEnded;

    case Unread = 'unread';
    case Read = 'read';

    /**
     * The word a notification's reader names its status by.
     */
    public function label(): string
    {
        return match ($this) {
            self::Unread => __('notifications.status.label.unread'),
            self::Read => __('notifications.status.label.read'),
        };
    }

    /**
     * The tone a notification's state badge shows in.
     */
    public function tone(): StateTone
    {
        return match ($this) {
            self::Unread => StateTone::Busy,
            self::Read => StateTone::Quiet,
        };
    }

    /**
     * The row with the mark an unread notification shows on its icon; a read one shows none.
     */
    public function markOn(ListPageItemData $item): ListPageItemData
    {
        return match ($this) {
            self::Unread => $item->withMark(IconMark::Busy, $this->label()),
            self::Read => $item,
        };
    }

    /**
     * Whether the notification has ended.
     */
    public function isEnded(): bool
    {
        return false;
    }
}
