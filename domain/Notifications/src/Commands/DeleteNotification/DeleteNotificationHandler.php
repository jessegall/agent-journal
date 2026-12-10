<?php

declare(strict_types=1);

namespace Domain\Notifications\Commands\DeleteNotification;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Notifications\Models\Notification;

#[Handles(DeleteNotificationCommand::class)]
final readonly class DeleteNotificationHandler extends CommandHandler
{
    public function handle(Notification $notification): void
    {
        $notification->delete();
    }
}
