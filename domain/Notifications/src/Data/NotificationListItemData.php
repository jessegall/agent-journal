<?php

declare(strict_types=1);

namespace Domain\Notifications\Data;

use App\Http\Data\ListPageItemData;
use App\Http\Enums\Icon;
use Domain\Notifications\Models\Notification;

/**
 * A notification as an item of its list, built from the model.
 */
final class NotificationListItemData extends ListPageItemData
{
    /**
     * A notification as an item of the notifications list, with its number, title and status.
     */
    public static function fromNotification(Notification $notification): ListPageItemData
    {
        $href = route('notifications.show', $notification->id);
        $item = self::of($notification->id, $notification->title, Icon::Activity, $href)->withLine($notification->text);

        return $notification->status->markOn($item);
    }
}
