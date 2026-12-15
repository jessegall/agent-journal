<?php

declare(strict_types=1);

namespace Domain\Notifications\Data;

use App\Enums\Icon;
use App\Http\Data\RecordReaderData;
use Domain\Notifications\Models\Notification;

/**
 * A notification as the reader beside its list shows it, built from the model.
 */
final class NotificationReaderData extends RecordReaderData
{
    /**
     * The notification with its status, its recipient and its text.
     */
    public static function fromNotification(Notification $notification): RecordReaderData
    {
        return self::titled($notification->title)
            ->withIcon(Icon::Activity)
            ->withMeta(__('notifications.from_notification.with_meta', ['number' => $notification->number]))
            ->withState($notification->status->label(), $notification->status->tone())
            ->withField(__('notifications.reader_recipient'), $notification->recipient)
            ->withMarkdownBody($notification->text);
    }
}
