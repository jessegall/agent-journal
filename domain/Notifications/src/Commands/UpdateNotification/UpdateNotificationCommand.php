<?php

declare(strict_types=1);

namespace Domain\Notifications\Commands\UpdateNotification;

use App\Engine\Bus\Attributes\Target;
use Domain\Notifications\Commands\NotificationCommand;
use Domain\Notifications\Data\UpdateNotificationData;
use Domain\Notifications\Models\Notification;

/**
 * Changes a notification.
 */
final readonly class UpdateNotificationCommand extends NotificationCommand
{
    /**
     * @param  list<string>  $notificationIds
     * @param  UpdateNotificationData  $data
     */
    public function __construct(
        #[Target(Notification::class)]
        public array $notificationIds,
        public UpdateNotificationData $data,
    ) {}
}
