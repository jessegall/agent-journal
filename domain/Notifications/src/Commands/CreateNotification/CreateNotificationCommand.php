<?php

declare(strict_types=1);

namespace Domain\Notifications\Commands\CreateNotification;

use App\Engine\Bus\Attributes\AuthenticatedActor;
use Domain\Notifications\Commands\NotificationCommand;
use Domain\Notifications\Data\CreateNotificationData;

/**
 * Creates a notification with the next notification number.
 */
final readonly class CreateNotificationCommand extends NotificationCommand
{
    public function __construct(
        #[AuthenticatedActor]
        public string $actorId,
        public CreateNotificationData $data,
    ) {}
}
