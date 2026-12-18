<?php

declare(strict_types=1);

namespace Domain\Notifications\Commands\CreateNotification;

use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Notifications\Commands\NotificationCommand;
use Domain\Notifications\Data\CreateNotificationData;
use Domain\Notifications\Resources\NotificationResource;

/**
 * Creates a notification with the next notification number.
 *
 * @extends NotificationCommand<NotificationResource>
 */
final readonly class CreateNotificationCommand extends NotificationCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        public CreateNotificationData $data,
    ) {}
}
