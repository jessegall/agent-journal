<?php

declare(strict_types=1);

namespace Domain\Notifications\Http;

use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\CreationFormData;
use App\Http\Data\RecordReaderData;
use Domain\Notifications\Commands\UpdateNotification\UpdateNotificationCommand;
use Domain\Notifications\Enums\NotificationStatus;

/**
 * The action of a notification's reader: Mark read while it is unread, Mark unread after.
 */
enum NotificationAction: string
{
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
     * The reader with this action on it, opening its form for the notification.
     */
    public function addTo(RecordReaderData $reader, string $notificationId): RecordReaderData
    {
        $status = $this->status();
        $url = ReaderActionAddress::of(UpdateNotificationCommand::class, $notificationId, ['status' => $status]);
        $form = CreationFormData::of("notifications.{$this->value}", $this->label(), [], $this->label(), $url);

        return $reader->withPrimaryFormAction($this->label(), $form);
    }

    /**
     * The action's word on its button.
     */
    public function label(): string
    {
        return match ($this) {
            self::MarkRead => 'Mark read',
            self::MarkUnread => 'Mark unread',
        };
    }

    /**
     * The status the action moves the notification to.
     */
    private function status(): NotificationStatus
    {
        return match ($this) {
            self::MarkRead => NotificationStatus::Read,
            self::MarkUnread => NotificationStatus::Unread,
        };
    }
}
