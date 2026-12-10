<?php

declare(strict_types=1);

namespace Domain\Notifications\Commands\UpdateNotification;

use App\Engine\Bus\Attributes\AuthenticatedActor;
use App\Engine\Bus\Attributes\Target;
use Domain\Notifications\Commands\NotificationCommand;
use Domain\Notifications\Data\UpdateNotificationData;
use Domain\Notifications\Models\Notification;

/**
 * Changes a notification.
 */
final readonly class UpdateNotificationCommand extends NotificationCommand
{
    public function __construct(
        #[AuthenticatedActor]
        public string $actorId,
        #[Target(Notification::class)]
        public string $notificationId,
        public UpdateNotificationData $data,
    ) {}
}
