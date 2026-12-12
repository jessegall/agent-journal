<?php

declare(strict_types=1);

namespace Domain\Notifications\Data;

use App\Http\Data\PageActionData;
use App\Http\Data\RecordActionsData;
use Domain\Notifications\Commands\DeleteNotification\DeleteNotificationCommand;
use Domain\Notifications\Models\Notification;

/**
 * A notification's actions, in its list item's menu, built from the model.
 */
final class NotificationActionsData extends RecordActionsData
{
    private const string DELETE_LABEL = 'Delete';

    private const string DELETE_QUESTION = 'Delete this notification?';

    private const string DELETED = 'Notification deleted.';

    /**
     * Deleting the notification, once it is confirmed.
     */
    public static function fromNotification(Notification $notification): self
    {
        $delete = PageActionData::deleteThrough(
            self::DELETE_LABEL,
            DeleteNotificationCommand::class,
            $notification->id,
            self::DELETE_QUESTION,
            self::DELETED,
        );

        return self::of([$delete]);
    }
}
