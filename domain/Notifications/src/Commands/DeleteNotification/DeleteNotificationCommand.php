<?php

declare(strict_types=1);

namespace Domain\Notifications\Commands\DeleteNotification;

use App\Engine\Bus\Attributes\Target;
use Domain\Notifications\Commands\NotificationCommand;
use Domain\Notifications\Models\Notification;

/**
 * Deletes a notification.
 *
 * @extends NotificationCommand<null>
 */
final readonly class DeleteNotificationCommand extends NotificationCommand
{
    public function __construct(
        #[Target(Notification::class)]
        public string $notificationId,
    ) {}
}
