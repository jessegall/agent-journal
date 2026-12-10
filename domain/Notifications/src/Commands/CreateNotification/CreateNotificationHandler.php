<?php

declare(strict_types=1);

namespace Domain\Notifications\Commands\CreateNotification;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Notifications\Data\CreateNotificationData;
use Domain\Notifications\Models\Notification;

#[Handles(CreateNotificationCommand::class)]
final readonly class CreateNotificationHandler extends CommandHandler
{
    /**
     * Creates the notification with the next number.
     */
    public function handle(Actor $actor, CreateNotificationData $data): Notification
    {
        return Notification::create($actor, $data);
    }
}
