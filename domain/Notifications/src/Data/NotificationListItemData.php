<?php

declare(strict_types=1);

namespace Domain\Notifications\Data;

use App\Enums\Icon;
use App\Http\Data\ListPageItemData;
use App\Http\Data\PageActionData;
use Carbon\CarbonImmutable;
use Domain\Notifications\Commands\UpdateNotification\UpdateNotificationCommand;
use Domain\Notifications\Enums\NotificationStatus;
use Domain\Notifications\Http\NotificationAction;
use Domain\Notifications\Models\Notification;

/**
 * A notification as an item of its list, built from the model.
 */
final class NotificationListItemData extends ListPageItemData
{
    /**
     * A notification as an item of the notifications list, with its number, title and status. An unread one marks
     * itself read when it is opened.
     */
    public static function fromNotification(Notification $notification): ListPageItemData
    {
        $href = route('notifications.show', $notification->id);
        $item = self::of($notification->id, $notification->title, Icon::Activity, $href)->withLine($notification->text);

        foreach ($notification->since as $since) {
            $item = $item->withLineSince(CarbonImmutable::parse($since));
        }

        $item = $notification->status->showOn($item);

        if ($notification->status === NotificationStatus::Read) {
            return $item;
        }

        return $item->withOpenAction(self::markReadOf($notification));
    }

    /**
     * The action that marks the notification read through the command of its reader.
     */
    private static function markReadOf(Notification $notification): PageActionData
    {
        return PageActionData::ofCommand(
            NotificationAction::MarkRead->label(),
            UpdateNotificationCommand::class,
            $notification->id,
            ['status' => NotificationAction::MarkRead->status()],
        );
    }
}
