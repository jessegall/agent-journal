<?php

declare(strict_types=1);

namespace Domain\Notifications\Commands\DeleteNotification;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Bus\Enums\PageOutcome;
use Domain\Notifications\Commands\NotificationCommand;
use Domain\Notifications\Models\Notification;

/**
 * Deletes a notification.
 *
 * @extends NotificationCommand<null>
 */
#[PageCommand(outcome: PageOutcome::List)]
#[Policy(Notification::class, Authorize::Delete)]
final readonly class DeleteNotificationCommand extends NotificationCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(Notification::class)]
        public string $notificationId,
    ) {}
}
