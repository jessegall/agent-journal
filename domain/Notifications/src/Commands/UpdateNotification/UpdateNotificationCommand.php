<?php

declare(strict_types=1);

namespace Domain\Notifications\Commands\UpdateNotification;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Notifications\Commands\NotificationCommand;
use Domain\Notifications\Data\UpdateNotificationData;
use Domain\Notifications\Models\Notification;
use Domain\Notifications\Resources\NotificationResource;

/**
 * Changes a notification.
 *
 * @extends NotificationCommand<list<NotificationResource>>
 */
#[InternalCommand]
final readonly class UpdateNotificationCommand extends NotificationCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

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
