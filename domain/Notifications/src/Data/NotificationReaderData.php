<?php

declare(strict_types=1);

namespace Domain\Notifications\Data;

use App\Enums\Icon;
use App\Http\Data\RecordReaderData;
use Carbon\CarbonImmutable;
use Domain\Notifications\Models\Notification;

/**
 * A notification as the reader beside its list shows it, built from the model.
 */
final class NotificationReaderData extends RecordReaderData
{
    /**
     * The notification with its status and its text.
     */
    public static function fromNotification(Notification $notification): RecordReaderData
    {
        $reader = self::titled($notification->title)
            ->withIcon(Icon::Activity)
            ->withMeta(__('notifications.from_notification.with_meta', ['number' => $notification->number]))
            ->withMarkdownBody($notification->text);

        foreach ($notification->since as $since) {
            $label = __('notifications.from_notification.since_label');

            $reader = $reader->withTimeField($label, CarbonImmutable::parse($since));
        }

        return $reader;
    }
}
