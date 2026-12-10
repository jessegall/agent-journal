<?php

declare(strict_types=1);

namespace Domain\Notifications\Commands\DeleteNotification;

use App\Engine\Bus\Attributes\AuthenticatedActor;
use App\Engine\Bus\Attributes\Target;
use Domain\Notifications\Commands\NotificationCommand;
use Domain\Notifications\Models\Notification;

/**
 * Deletes a notification.
 */
final readonly class DeleteNotificationCommand extends NotificationCommand
{
    public function __construct(
        #[AuthenticatedActor]
        public string $actorId,
        #[Target(Notification::class)]
        public string $notificationId,
    ) {}
}
