<?php

declare(strict_types=1);

namespace Domain\Notifications\Commands\DeleteNotification;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Notifications\Commands\NotificationCommand;
use Domain\Notifications\Models\Notification;

/**
 * Deletes a notification.
 *
 * @extends NotificationCommand<null>
 */
#[InternalCommand]
final readonly class DeleteNotificationCommand extends NotificationCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(Notification::class)]
        public string $notificationId,
    ) {}
}
