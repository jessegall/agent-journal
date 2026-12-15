<?php

declare(strict_types=1);

namespace Domain\Notifications\Commands\UpdateNotification;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Notifications\Data\UpdateNotificationData;
use Domain\Notifications\Models\Notification;

#[Handles(UpdateNotificationCommand::class)]
final readonly class UpdateNotificationHandler extends CommandHandler
{
    /**
     * Updates each chosen notification with the given changes, each raising its own event.
     *
     * @param  list<Notification>  $notifications
     * @param  UpdateNotificationData  $data
     * @return list<Notification>
     */
    public function handle(array $notifications, UpdateNotificationData $data): array
    {
        foreach ($notifications as $notification) {
            $notification->updateWith($data);
        }

        return $notifications;
    }
}
