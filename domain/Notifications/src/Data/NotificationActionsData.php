<?php

declare(strict_types=1);

namespace Domain\Notifications\Data;

use App\Http\Data\PageActionData;
use App\Http\Data\RecordActionsData;
use Domain\Notifications\Commands\DeleteNotification\DeleteNotificationCommand;
use Domain\Notifications\Commands\UpdateNotification\UpdateNotificationCommand;
use Domain\Notifications\Http\NotificationAction;
use Domain\Notifications\Models\Notification;

/**
 * A notification's actions in its list item's menu and on its reader, built from the model.
 */
final class NotificationActionsData extends RecordActionsData
{
    private const string DELETE_QUESTION = 'Delete this notification?';

    private const string DELETED = 'Notification deleted.';

    /**
     * Marking the notification read or unread, then deleting it.
     */
    public static function fromNotification(Notification $notification): self
    {
        $action = NotificationAction::offeredFor($notification->status);
        $values = ['status' => $action->status()];

        $mark = PageActionData::ofCommand(
            $action->label(),
            UpdateNotificationCommand::class,
            $notification->id,
            $values,
        );

        return self::of([])
            ->withPrimaryAction($mark)
            ->withDelete(DeleteNotificationCommand::class, $notification->id, self::DELETE_QUESTION, self::DELETED);
    }
}
