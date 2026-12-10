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
     * Updates the notification with the given changes.
     */
    public function handle(Notification $notification, UpdateNotificationData $data): Notification
    {
        $notification->updateWith($data);

        return $notification;
    }
}
